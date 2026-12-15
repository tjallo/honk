<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\LifetimeStats;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehicleStatsData extends Data
{
    /**
     * @param  list<CategoryCostData>  $costs_by_category
     * @param  list<YearStatsData>  $years
     * @param  list<MonthCostData>  $monthly_costs
     * @param  list<ConsumptionPointData>  $consumption_series
     * @param  list<PricePointData>  $price_series
     */
    public function __construct(
        public readonly int $distance_km,
        public readonly ?int $days_owned,
        public readonly ?float $km_per_month,
        public readonly ?float $km_per_year,
        /** Paid. */
        public readonly int $total_spend_cents,
        /** Spread over what each payment covers, up to now. */
        public readonly int $cost_to_date_cents,
        public readonly ?float $cost_per_km_cents,
        public readonly ?float $fuel_cost_per_km_cents,
        public readonly ?float $running_cost_per_km_cents,
        public readonly ?int $cost_per_month_cents,
        public readonly array $costs_by_category,
        public readonly ?int $ownership_cost_cents,
        public readonly ?float $ownership_cost_per_km_cents,
        public readonly ?int $ownership_cost_per_month_cents,
        public readonly float $total_litres,
        public readonly int $fill_up_count,
        public readonly ?ConsumptionData $consumption,
        public readonly ?float $best_litres_per_100km,
        public readonly ?float $worst_litres_per_100km,
        public readonly ?float $average_km_between_fill_ups,
        public readonly ?float $price_per_litre_cents,
        public readonly ?float $cheapest_price_per_litre_cents,
        public readonly ?float $dearest_price_per_litre_cents,
        public readonly ?float $range_km,
        public readonly array $years,
        public readonly array $monthly_costs,
        public readonly array $consumption_series,
        public readonly array $price_series,
    ) {}

    public static function fromModel(Vehicle $vehicle): self
    {
        return LifetimeStats::compute(
            today: Today::date(),
            startingOdometerKm: $vehicle->starting_odometer_km,
            expenses: array_values($vehicle->expenses()->with('category')->get()->map(fn (Expense $expense): array => [
                'date' => $expense->date->toDateString(),
                'amount_cents' => $expense->amount_cents,
                'category' => $expense->category->displayName(),
                'is_fuel' => $expense->category->is_system && $expense->category->name === 'Fuel',
                'is_fixed' => $expense->category->is_fixed,
                'covers_from' => $expense->covers_from?->toDateString(),
                'covers_to' => $expense->covers_to?->toDateString(),
            ])->all()),
            fillUps: array_values($vehicle->fuelEntries()->complete()->with('expense')->get()->map(fn (FuelEntry $entry): array => [
                'id' => $entry->id,
                'date' => $entry->date->toDateString(),
                'odometer_km' => (int) $entry->odometer_km,
                'litres' => (float) $entry->litres,
                'missed_previous' => $entry->missed_previous,
                'is_full' => $entry->is_full,
                'amount_cents' => (int) $entry->expense?->amount_cents,
            ])->all()),
            readings: array_values($vehicle->odometerReadings()->get()->map(fn (OdometerReading $reading): array => [
                'date' => $reading->date->toDateString(),
                'odometer_km' => $reading->odometer_km,
            ])->all()),
            purchaseDate: $vehicle->purchase_date?->toDateString(),
            purchasePriceCents: $vehicle->purchase_price_cents,
            soldDate: $vehicle->sold_date?->toDateString(),
            salePriceCents: $vehicle->sale_price_cents,
            estimatedValueCents: $vehicle->estimated_value_cents,
            tankLitres: $vehicle->tank_litres === null ? null : (float) $vehicle->tank_litres,
        );
    }
}
