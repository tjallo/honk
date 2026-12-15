<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\confirm;

#[Signature('honk:orphans {--vehicle= : Give the orphans of this vehicle\'s owner to that vehicle}')]
#[Description('List expenses, recurring expenses and documents without a vehicle')]
final class OrphanedRecords extends Command
{
    private const array TABLES = ['expenses', 'recurring_expenses', 'documents'];

    public function handle(): int
    {
        $vehicleId = $this->option('vehicle');

        if ($vehicleId === null) {
            return $this->report();
        }

        $vehicle = Vehicle::query()->find($vehicleId);

        if ($vehicle === null) {
            $this->error("Vehicle {$vehicleId} does not exist.");

            return self::FAILURE;
        }

        $count = $this->count($vehicle->user_id);

        if ($count === 0) {
            $this->info('Nothing to assign.');

            return self::SUCCESS;
        }

        if (! confirm("Assign {$count} records to {$vehicle->name} ({$vehicle->user->email})?")) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($vehicle): void {
            foreach (self::TABLES as $table) {
                DB::table($table)->where('user_id', $vehicle->user_id)->whereNull('vehicle_id')->update(['vehicle_id' => $vehicle->id]);
            }
        });

        $this->info("Assigned {$count} records.");

        return self::SUCCESS;
    }

    private function report(): int
    {
        $rows = [];

        foreach (User::query()->orderBy('id')->get() as $user) {
            $counts = array_map(fn (string $table): int => DB::table($table)->where('user_id', $user->id)->whereNull('vehicle_id')->count(), self::TABLES);

            if (array_sum($counts) > 0) {
                $rows[] = [$user->email, ...$counts];
            }
        }

        if ($rows === []) {
            $this->info('No orphaned records.');

            return self::SUCCESS;
        }

        $this->table(['User', 'Expenses', 'Recurring', 'Documents'], $rows);

        return self::SUCCESS;
    }

    private function count(int $userId): int
    {
        return array_sum(array_map(fn (string $table): int => DB::table($table)->where('user_id', $userId)->whereNull('vehicle_id')->count(), self::TABLES));
    }
}
