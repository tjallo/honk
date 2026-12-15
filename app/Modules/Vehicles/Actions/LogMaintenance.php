<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Actions;

use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/**
 * Writes a maintenance record together with its expense, odometer reading and intervals.
 * Without a cost there is no expense; work done by a previous owner also has no reading.
 */
final class LogMaintenance
{
    /**
     * @param  array{date: string|null, odometer_km: int, title: string, amount_cents: int|null, by_previous_owner: bool, service_interval_ids: list<int>, notes: string|null}  $input
     */
    public function handle(Vehicle $vehicle, array $input, ?MaintenanceRecord $record = null): MaintenanceRecord
    {
        return DB::transaction(function () use ($vehicle, $input, $record): MaintenanceRecord {
            $record ??= (new MaintenanceRecord)->vehicle()->associate($vehicle);
            $record->fill($input);
            $expense = $record->expense;

            if ($input['amount_cents'] !== null && $input['date'] !== null) {
                $record->expense()->associate($this->writeExpense($vehicle, $expense, [
                    'date' => $input['date'],
                    'amount_cents' => $input['amount_cents'],
                    'description' => $input['title'],
                ]));
                $record->save();
            } else {
                $record->expense()->dissociate();
                $record->save();
                $expense?->delete();
            }

            $source = ['source_type' => MaintenanceRecord::SOURCE, 'source_id' => $record->id];

            if ($input['by_previous_owner'] || $input['date'] === null) {
                $vehicle->odometerReadings()->where($source)->delete();
            } else {
                $vehicle->odometerReadings()->updateOrCreate($source, ['date' => $input['date'], 'odometer_km' => $input['odometer_km']]);
            }

            $record->serviceIntervals()->sync($input['service_interval_ids']);

            return $record;
        });
    }

    /**
     * @param  array{date: string, amount_cents: int, description: string}  $attributes
     */
    private function writeExpense(Vehicle $vehicle, ?Expense $expense, array $attributes): Expense
    {
        if ($expense !== null) {
            $expense->update($attributes);

            return $expense;
        }

        return $vehicle->user->expenses()->create([
            ...$attributes,
            'vehicle_id' => $vehicle->id,
            'category_id' => $vehicle->user->categories()->where('name', 'Maintenance')->where('is_system', true)->firstOrFail()->id,
        ]);
    }
}
