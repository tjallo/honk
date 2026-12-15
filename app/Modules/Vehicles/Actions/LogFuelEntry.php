<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Actions;

use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Writes a fill-up together with its expense and odometer reading. A draft, still
 * missing the odometer, litres or price, gets neither.
 */
final class LogFuelEntry
{
    /**
     * @param  array{date: string, odometer_km: int|null, litres: string|null, amount_cents: int|null, is_full: bool, missed_previous: bool, fuel_grade_id: int|null, station: string|null, notes: string|null}  $input
     */
    public function handle(Vehicle $vehicle, array $input, ?FuelEntry $entry = null): FuelEntry
    {
        return DB::transaction(function () use ($vehicle, $input, $entry): FuelEntry {
            $entry ??= (new FuelEntry)->vehicle()->associate($vehicle);
            $entry->fill($input);

            if ($input['odometer_km'] === null || $input['litres'] === null || $input['amount_cents'] === null) {
                $entry->pending_amount_cents = $input['amount_cents'];
                $entry->save();

                return $entry;
            }

            $entry->expense()->associate($this->writeExpense($vehicle, $entry->expense, [
                'date' => $input['date'],
                'amount_cents' => $input['amount_cents'],
                'description' => Format::number((float) $input['litres'], 1).' l',
            ]));
            $entry->pending_amount_cents = null;
            $entry->save();

            $vehicle->odometerReadings()->updateOrCreate(
                ['source_type' => FuelEntry::SOURCE, 'source_id' => $entry->id],
                ['date' => $input['date'], 'odometer_km' => $input['odometer_km']],
            );

            return $entry;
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
            'category_id' => $vehicle->user->categories()->where('name', 'Fuel')->where('is_system', true)->firstOrFail()->id,
        ]);
    }
}
