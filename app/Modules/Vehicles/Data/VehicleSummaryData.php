<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Ledger\CostSpread;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\FuelConsumption;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehicleSummaryData extends Data
{
    private const int UPCOMING_LIMIT = 3;

    /**
     * @param  list<CategoryCostData>  $costs_by_category
     * @param  list<UpcomingExpenseData>  $upcoming
     * @param  list<DueItemData>  $due
     */
    public function __construct(
        public readonly VehicleData $vehicle,
        public readonly ?ConsumptionData $last_consumption,
        public readonly ?ConsumptionData $average_consumption,
        public readonly int $cost_this_year_cents,
        public readonly int $paid_this_year_cents,
        public readonly array $costs_by_category,
        public readonly array $upcoming,
        public readonly array $due,
        public readonly ?float $cost_per_km_cents,
        public readonly ?float $range_km,
    ) {}

    public static function fromModel(Vehicle $vehicle): self
    {
        $today = Today::date();
        $fillUps = $vehicle->fillUps();
        // Paid this year, or covering part of it.
        $expenses = $vehicle->expenses()->with('category')
            ->where(fn (Builder $query) => $query
                ->whereYear('date', $today->year)
                ->orWhere(fn (Builder $covering) => $covering
                    ->whereDate('covers_from', '<=', $today->endOfYear())
                    ->whereDate('covers_to', '>=', $today->startOfYear())))
            ->get();

        // Like the overview: months still to come are not a cost yet.
        $upTo = ($vehicle->sold_date ?? $today)->format('Y-m');
        $costThisYear = fn (Expense $expense): int => array_sum(array_filter(
            CostSpread::byMonth($expense->amount_cents, $expense->date->toDateString(), $expense->covers_from?->toDateString(), $expense->covers_to?->toDateString()),
            fn (string $month): bool => str_starts_with($month, $today->year.'-') && $month <= $upTo,
            ARRAY_FILTER_USE_KEY,
        ));

        $costs = $expenses
            ->groupBy(fn (Expense $expense): string => $expense->category->displayName())
            ->map(fn ($group, string $category): CategoryCostData => new CategoryCostData(
                $category,
                (int) $group->sum($costThisYear),
            ))
            ->filter(fn (CategoryCostData $cost): bool => $cost->amount_cents !== 0)
            ->sortByDesc(fn (CategoryCostData $cost): int => $cost->amount_cents);

        $upcoming = $vehicle->recurringExpenses()->get()
            ->map(function (RecurringExpense $recurring) use ($today): ?UpcomingExpenseData {
                $next = $recurring->schedule()->nextAfter($today);

                return $next === null ? null : new UpcomingExpenseData(
                    $recurring->id,
                    $recurring->description,
                    $next->toDateString(),
                    $recurring->amount_cents,
                );
            })
            ->filter()
            ->sortBy(fn (UpcomingExpenseData $item): string => $item->date)
            ->take(self::UPCOMING_LIMIT);

        $stats = VehicleStatsData::fromModel($vehicle);

        return new self(
            vehicle: VehicleData::fromModel($vehicle),
            last_consumption: ConsumptionData::fromConsumption(FuelConsumption::latest($fillUps)),
            average_consumption: ConsumptionData::fromConsumption(FuelConsumption::recentAverage($fillUps, $today)),
            cost_this_year_cents: (int) $expenses->sum($costThisYear),
            paid_this_year_cents: (int) $expenses
                ->filter(fn (Expense $expense): bool => $expense->date->year === $today->year)
                ->sum(fn (Expense $expense): int => $expense->amount_cents),
            costs_by_category: array_values($costs->all()),
            upcoming: array_values($upcoming->all()),
            due: $vehicle->archived_at === null ? DueItemData::forVehicle($vehicle, $today) : [],
            cost_per_km_cents: $stats->cost_per_km_cents,
            range_km: $stats->range_km,
        );
    }
}
