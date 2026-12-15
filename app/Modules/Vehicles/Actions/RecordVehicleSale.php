<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Actions;

use App\Modules\Ledger\Actions\EndRecurringExpenses;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Writes a sale together with the final odometer reading.
 */
final class RecordVehicleSale
{
    public function __construct(private readonly EndRecurringExpenses $endRecurring) {}

    /**
     * @param  array{sold_date: string, sale_price_cents: int|null, odometer_km: int}  $input
     */
    public function handle(Vehicle $vehicle, array $input): void
    {
        DB::transaction(function () use ($vehicle, $input): void {
            // An edited sale can move to a later date, so start from the open charges again.
            if ($vehicle->sold_date !== null) {
                $this->endRecurring->undo($vehicle);
            }

            $this->endRecurring->handle($vehicle, CarbonImmutable::parse($input['sold_date']));

            $vehicle->fill(['sold_date' => $input['sold_date'], 'sale_price_cents' => $input['sale_price_cents']]);
            $vehicle->archived_at ??= now();
            $vehicle->save();

            $vehicle->odometerReadings()->updateOrCreate(
                ['source_type' => Vehicle::SALE_SOURCE, 'source_id' => $vehicle->id],
                ['date' => $input['sold_date'], 'odometer_km' => $input['odometer_km']],
            );
        });
    }

    public function undo(Vehicle $vehicle): void
    {
        DB::transaction(function () use ($vehicle): void {
            $vehicle->fill(['sold_date' => null, 'sale_price_cents' => null]);
            $vehicle->archived_at = null;
            $vehicle->save();

            $this->endRecurring->undo($vehicle);
            $vehicle->odometerReadings()->where('source_type', Vehicle::SALE_SOURCE)->delete();
        });
    }
}
