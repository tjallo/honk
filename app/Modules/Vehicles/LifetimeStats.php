<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use App\Modules\Ledger\CostSpread;
use App\Modules\Vehicles\Data\CategoryCostData;
use App\Modules\Vehicles\Data\ConsumptionData;
use App\Modules\Vehicles\Data\ConsumptionPointData;
use App\Modules\Vehicles\Data\MonthCostData;
use App\Modules\Vehicles\Data\PricePointData;
use App\Modules\Vehicles\Data\VehicleStatsData;
use App\Modules\Vehicles\Data\YearStatsData;
use Carbon\CarbonImmutable;

/**
 * Lifetime figures of one vehicle. Rates are cents per km or per litre; a figure
 * whose inputs are missing is null.
 *
 * @phpstan-type StatsExpense array{date: string, amount_cents: int, category: string, is_fuel: bool, is_fixed: bool, covers_from: string|null, covers_to: string|null}
 * @phpstan-type StatsFillUp array{id: int, date: string, odometer_km: int, litres: float, missed_previous: bool, is_full: bool, amount_cents: int}
 * @phpstan-type StatsReading array{date: string, odometer_km: int}
 */
final class LifetimeStats
{
    private const float DAYS_PER_YEAR = 365.25;

    /**
     * @param  list<StatsExpense>  $expenses
     * @param  list<StatsFillUp>  $fillUps
     * @param  list<StatsReading>  $readings
     */
    public static function compute(
        CarbonImmutable $today,
        int $startingOdometerKm,
        array $expenses = [],
        array $fillUps = [],
        array $readings = [],
        ?string $purchaseDate = null,
        ?int $purchasePriceCents = null,
        ?string $soldDate = null,
        ?int $salePriceCents = null,
        ?float $tankLitres = null,
        ?int $estimatedValueCents = null,
    ): VehicleStatsData {
        $distance = max(0, max([$startingOdometerKm, ...array_column($readings, 'odometer_km')]) - $startingOdometerKm);

        $recordDates = [...array_column($expenses, 'date'), ...array_column($fillUps, 'date'), ...array_column($readings, 'date')];
        $start = $purchaseDate ?? ($recordDates === [] ? null : min($recordDates));
        $end = $soldDate ?? $today->toDateString();
        $days = $start === null ? null : max(0, (int) CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)));
        $months = $days === null || $days === 0 ? null : $days / (self::DAYS_PER_YEAR / 12);

        $spend = self::sum($expenses);
        // Rates use the cost spread over what it covers, up to now: what is prepaid for later
        // months doesn't count yet.
        $endMonth = substr($end, 0, 7);
        $costSoFar = self::costUpTo($expenses, $endMonth);
        $fuelCostSoFar = self::costUpTo(array_values(array_filter($expenses, fn (array $expense): bool => $expense['is_fuel'])), $endMonth);
        $runningCostSoFar = self::costUpTo(array_values(array_filter($expenses, fn (array $expense): bool => ! $expense['is_fixed'])), $endMonth);
        // What the vehicle is still worth is not a cost: the sale price once sold, else the estimate.
        $worth = $soldDate === null ? $estimatedValueCents : $salePriceCents;
        $ownershipCost = $purchasePriceCents === null ? null : $purchasePriceCents + $costSoFar - ($worth ?? 0);

        $litres = (float) array_sum(array_column($fillUps, 'litres'));
        $fuelCost = array_sum(array_column($fillUps, 'amount_cents'));
        $prices = array_map(
            fn (array $fillUp): float => $fillUp['amount_cents'] / $fillUp['litres'],
            array_values(array_filter($fillUps, fn (array $fillUp): bool => $fillUp['litres'] > 0)),
        );

        [$costByMonth, $paidByMonth] = self::monthMaps($expenses);

        $figures = FuelConsumption::perFillUp($fillUps);
        $lifetime = FuelConsumption::total($figures);
        $rates = array_map(fn (Consumption $figure): float => $figure->litresPer100Km(), array_values($figures));
        $recent = FuelConsumption::recentAverage($fillUps, $today) ?? $lifetime;

        return new VehicleStatsData(
            distance_km: $distance,
            days_owned: $days,
            km_per_month: $months === null ? null : $distance / $months,
            km_per_year: $months === null ? null : $distance / $months * 12,
            total_spend_cents: $spend,
            cost_to_date_cents: $costSoFar,
            cost_per_km_cents: self::perKm($costSoFar, $distance),
            fuel_cost_per_km_cents: self::perKm($fuelCostSoFar, $distance),
            running_cost_per_km_cents: self::perKm($runningCostSoFar, $distance),
            cost_per_month_cents: $months === null ? null : (int) round($costSoFar / $months),
            costs_by_category: self::byCategory($expenses, $endMonth),
            ownership_cost_cents: $ownershipCost,
            ownership_cost_per_km_cents: $ownershipCost === null ? null : self::perKm($ownershipCost, $distance),
            ownership_cost_per_month_cents: $ownershipCost === null || $months === null ? null : (int) round($ownershipCost / $months),
            total_litres: $litres,
            fill_up_count: count($fillUps),
            consumption: ConsumptionData::fromConsumption($lifetime),
            best_litres_per_100km: $rates === [] ? null : min($rates),
            worst_litres_per_100km: $rates === [] ? null : max($rates),
            average_km_between_fill_ups: $lifetime === null ? null : $lifetime->distanceKm / count($figures),
            price_per_litre_cents: $litres > 0 ? $fuelCost / $litres : null,
            cheapest_price_per_litre_cents: $prices === [] ? null : min($prices),
            dearest_price_per_litre_cents: $prices === [] ? null : max($prices),
            range_km: $tankLitres === null || $recent === null ? null : $tankLitres / $recent->litresPer100Km() * 100,
            years: self::years($startingOdometerKm, $fillUps, $readings, $figures, $start, $end, $costByMonth, $paidByMonth),
            monthly_costs: self::monthlyCosts($expenses, $purchaseDate, $end),
            consumption_series: self::consumptionSeries($fillUps, $figures),
            price_series: self::priceSeries($fillUps),
        );
    }

    private static function yearOf(string $date): int
    {
        return (int) substr($date, 0, 4);
    }

    /**
     * Cost spread over the cover periods, and what was paid in the month itself.
     *
     * @param  list<StatsExpense>  $expenses
     * @return array{0: array<string, int>, 1: array<string, int>} both keyed by 'Y-m'
     */
    private static function monthMaps(array $expenses): array
    {
        $cost = [];
        $paid = [];

        foreach ($expenses as $expense) {
            foreach (CostSpread::byMonth($expense['amount_cents'], $expense['date'], $expense['covers_from'], $expense['covers_to']) as $month => $cents) {
                $cost[$month] = ($cost[$month] ?? 0) + $cents;
            }
            $month = substr($expense['date'], 0, 7);
            $paid[$month] = ($paid[$month] ?? 0) + $expense['amount_cents'];
        }

        return [$cost, $paid];
    }

    /**
     * @param  array<string, int>  $byMonth
     */
    private static function sumOfYear(array $byMonth, int $year): int
    {
        return array_sum(array_filter($byMonth, fn (string $month): bool => self::yearOf($month) === $year, ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param  list<StatsExpense>  $expenses
     */
    private static function sum(array $expenses): int
    {
        return array_sum(array_column($expenses, 'amount_cents'));
    }

    private static function perKm(int $cents, int $distance): ?float
    {
        return $distance > 0 ? $cents / $distance : null;
    }

    /**
     * The spread cost of all months up to and including $month.
     *
     * @param  list<StatsExpense>  $expenses
     */
    private static function costUpTo(array $expenses, string $month): int
    {
        [$cost] = self::monthMaps($expenses);

        return array_sum(array_filter($cost, fn (string $key): bool => $key <= $month, ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param  list<StatsExpense>  $expenses
     * @return list<CategoryCostData>
     */
    private static function byCategory(array $expenses, string $endMonth): array
    {
        $totals = [];
        foreach ($expenses as $expense) {
            $totals[$expense['category']] = ($totals[$expense['category']] ?? 0) + self::costUpTo([$expense], $endMonth);
        }
        $totals = array_filter($totals);
        arsort($totals);

        return array_map(
            fn (string $category, int $cents): CategoryCostData => new CategoryCostData($category, $cents),
            array_keys($totals),
            array_values($totals),
        );
    }

    /**
     * One row per calendar year of ownership or with a record or cost, newest first.
     *
     * @param  list<StatsFillUp>  $fillUps
     * @param  list<StatsReading>  $readings
     * @param  array<int, Consumption>  $figures
     * @param  array<string, int>  $costByMonth
     * @param  array<string, int>  $paidByMonth
     * @return list<YearStatsData>
     */
    private static function years(int $startingKm, array $fillUps, array $readings, array $figures, ?string $start, string $end, array $costByMonth, array $paidByMonth): array
    {
        // Months that are still to come are not a cost yet.
        $costByMonth = array_filter($costByMonth, fn (string $month): bool => $month <= substr($end, 0, 7), ARRAY_FILTER_USE_KEY);
        $years = [];
        // Cost covering a year that has not started yet gets its row when it does.
        $costMonths = array_filter(array_keys($costByMonth), fn (string $month): bool => self::yearOf($month) <= self::yearOf($end));
        foreach ([...array_keys($paidByMonth), ...$costMonths, ...array_column($fillUps, 'date'), ...array_column($readings, 'date')] as $date) {
            $years[self::yearOf($date)] = true;
        }
        if ($start !== null) {
            foreach (range(self::yearOf($start), max(self::yearOf($start), self::yearOf($end))) as $year) {
                $years[$year] = true;
            }
        }
        krsort($years);

        $rows = [];
        foreach (array_keys($years) as $year) {
            $earlier = array_filter($readings, fn (array $reading): bool => self::yearOf($reading['date']) < $year);
            $before = max([$startingKm, ...array_column($earlier, 'odometer_km')]);
            $during = array_column(array_filter($readings, fn (array $reading): bool => self::yearOf($reading['date']) === $year), 'odometer_km');
            $km = $during === [] ? null : max(0, max($during) - $before);

            $yearFillUps = array_values(array_filter($fillUps, fn (array $fillUp): bool => self::yearOf($fillUp['date']) === $year));
            $total = FuelConsumption::total(array_intersect_key($figures, array_flip(array_column($yearFillUps, 'id'))));
            $spend = self::sumOfYear($paidByMonth, $year);

            $rows[] = new YearStatsData(
                year: $year,
                km: $km,
                litres: (float) array_sum(array_column($yearFillUps, 'litres')),
                litres_per_100km: $total?->litresPer100Km(),
                spend_cents: $spend,
                cost_cents: self::sumOfYear($costByMonth, $year),
                cost_per_km_cents: $km === null ? null : self::perKm(self::sumOfYear($costByMonth, $year), $km),
            );
        }

        return $rows;
    }

    /**
     * Every month up to the current or sold one, from the first that has a purchase, a payment
     * or spread cost; months without any stay in.
     *
     * @param  list<StatsExpense>  $expenses
     * @return list<MonthCostData>
     */
    private static function monthlyCosts(array $expenses, ?string $purchaseDate, string $end): array
    {
        $byCategory = [];
        $paid = [];

        foreach ($expenses as $expense) {
            [$cost, $paidNow] = self::monthMaps([$expense]);

            foreach ($cost as $month => $cents) {
                $byCategory[$month][$expense['category']] = ($byCategory[$month][$expense['category']] ?? 0) + $cents;
            }
            foreach ($paidNow as $month => $cents) {
                $paid[$month] = ($paid[$month] ?? 0) + $cents;
            }
        }

        $known = [...array_keys($byCategory), ...array_keys($paid)];

        if ($purchaseDate !== null) {
            $known[] = substr($purchaseDate, 0, 7);
        }

        if ($known === []) {
            return [];
        }

        $rows = [];
        $last = substr($end, 0, 7);

        for ($date = CarbonImmutable::parse(min($known).'-01'); $date->format('Y-m') <= $last; $date = $date->addMonth()) {
            $month = $date->format('Y-m');
            $categories = $byCategory[$month] ?? [];

            $rows[] = new MonthCostData(
                month: $month,
                categories: array_map(
                    fn (string $category, int $cents): CategoryCostData => new CategoryCostData($category, $cents),
                    array_keys($categories),
                    array_values($categories),
                ),
                paid_cents: $paid[$month] ?? 0,
            );
        }

        return $rows;
    }

    /**
     * @param  list<StatsFillUp>  $fillUps
     * @param  array<int, Consumption>  $figures
     * @return list<ConsumptionPointData> oldest first
     */
    private static function consumptionSeries(array $fillUps, array $figures): array
    {
        $measured = array_values(array_filter($fillUps, fn (array $fillUp): bool => isset($figures[$fillUp['id']])));
        usort($measured, fn (array $a, array $b): int => [$a['date'], $a['odometer_km']] <=> [$b['date'], $b['odometer_km']]);

        return array_map(function (array $point) use ($measured, $figures): ConsumptionPointData {
            $since = CarbonImmutable::parse($point['date'])->subMonthsNoOverflow(3)->toDateString();
            $window = array_column(array_filter(
                $measured,
                fn (array $other): bool => $other['date'] >= $since && $other['date'] <= $point['date'],
            ), 'id');

            return new ConsumptionPointData(
                date: $point['date'],
                litres_per_100km: $figures[$point['id']]->litresPer100Km(),
                average_3m: FuelConsumption::total(array_intersect_key($figures, array_flip($window)))?->litresPer100Km(),
            );
        }, $measured);
    }

    /**
     * @param  list<StatsFillUp>  $fillUps
     * @return list<PricePointData> oldest first
     */
    private static function priceSeries(array $fillUps): array
    {
        $priced = array_values(array_filter($fillUps, fn (array $fillUp): bool => $fillUp['litres'] > 0));
        usort($priced, fn (array $a, array $b): int => [$a['date'], $a['odometer_km']] <=> [$b['date'], $b['odometer_km']]);

        return array_map(
            fn (array $fillUp): PricePointData => new PricePointData($fillUp['date'], $fillUp['amount_cents'] / $fillUp['litres']),
            $priced,
        );
    }
}
