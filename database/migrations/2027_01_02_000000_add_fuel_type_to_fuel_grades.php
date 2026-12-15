<?php

declare(strict_types=1);

use App\Modules\Vehicles\Models\FuelGrade;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_grades', function (Blueprint $table): void {
            // Null means the grade is offered for every fuel type.
            $table->string('fuel_type')->nullable()->after('name');
        });

        // Everyone who signed up before the defaults existed gets them, without touching their own grades.
        DB::table('users')->orderBy('id')->each(function (object $user): void {
            $existing = DB::table('fuel_grades')->where('user_id', $user->id)->pluck('name')->all();
            $now = now();

            $missing = array_values(array_filter(
                FuelGrade::defaults(),
                fn (array $grade): bool => ! in_array($grade['name'], $existing, true),
            ));

            DB::table('fuel_grades')->insert(array_map(
                fn (array $grade): array => [...$grade, 'user_id' => $user->id, 'created_at' => $now, 'updated_at' => $now],
                $missing,
            ));
        });
    }

    public function down(): void
    {
        Schema::table('fuel_grades', fn (Blueprint $table) => $table->dropColumn('fuel_type'));
    }
};
