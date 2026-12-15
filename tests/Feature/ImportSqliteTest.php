<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

test('all data is copied into an empty database, parents first', function () {
    $file = sys_get_temp_dir().'/honk-import-'.uniqid().'.sqlite';
    touch($file);
    config(['database.connections.import_source' => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => true]]);
    Artisan::call('migrate', ['--database' => 'import_source', '--force' => true]);

    $source = DB::connection('import_source');
    $source->table('users')->insert(['id' => 7, 'name' => 'Old', 'email' => 'old@example.com', 'password' => 'x', 'locale' => 'nl', 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
    $source->table('vehicles')->insert(['id' => 3, 'user_id' => 7, 'name' => 'Golf', 'type' => 'car', 'fuel_type' => 'petrol', 'starting_odometer_km' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $source->table('odometer_readings')->insert(['vehicle_id' => 3, 'date' => '2026-01-01', 'odometer_km' => 5, 'source_type' => 'manual', 'created_at' => now(), 'updated_at' => now()]);

    $this->artisan('honk:import-sqlite', ['path' => $file])->assertSuccessful();

    expect(User::query()->sole())->email->toBe('old@example.com')->id->toBe(7)
        ->and(DB::table('vehicles')->where('user_id', 7)->value('name'))->toBe('Golf')
        ->and(DB::table('odometer_readings')->where('vehicle_id', 3)->count())->toBe(1);

    $this->artisan('honk:import-sqlite', ['path' => $file])->assertFailed();
    unlink($file);
});

test('a missing file is refused', function () {
    $this->artisan('honk:import-sqlite', ['path' => '/nonexistent.sqlite'])->assertFailed();
});
