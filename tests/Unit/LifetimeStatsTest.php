<?php

declare(strict_types=1);

use App\Modules\Vehicles\LifetimeStats;
use Carbon\CarbonImmutable;

function statsExpense(string $date, int $cents, string $category = 'Parts', bool $fuel = false, bool $fixed = false, ?string $from = null, ?string $to = null): array
{
    return ['date' => $date, 'amount_cents' => $cents, 'category' => $category, 'is_fuel' => $fuel, 'is_fixed' => $fixed, 'covers_from' => $from, 'covers_to' => $to];
}

function statsFillUp(int $id, string $date, int $km, float $litres, int $cents): array
{
    return ['id' => $id, 'date' => $date, 'odometer_km' => $km, 'litres' => $litres, 'missed_previous' => false, 'is_full' => true, 'amount_cents' => $cents];
}

$history = fn (): array => [
    'today' => CarbonImmutable::parse('2026-07-01'),
    'startingOdometerKm' => 10000,
    'expenses' => [
        statsExpense('2025-07-02', 2000, 'Fuel', fuel: true),
        statsExpense('2025-12-01', 3000, 'Insurance', fixed: true),
        statsExpense('2026-06-01', 2200, 'Fuel', fuel: true),
        statsExpense('2026-06-20', 800, 'Parts'),
    ],
    'fillUps' => [
        statsFillUp(1, '2025-07-02', 10000, 10, 2000),
        statsFillUp(2, '2025-09-01', 10200, 8, 1800),
        statsFillUp(3, '2026-06-01', 10400, 10, 2200),
    ],
    'readings' => [
        ['date' => '2025-07-02', 'odometer_km' => 10000],
        ['date' => '2025-09-01', 'odometer_km' => 10200],
        ['date' => '2026-06-01', 'odometer_km' => 10400],
    ],
];

test('distance, ownership and cost per km', function () use ($history) {
    $stats = LifetimeStats::compute(...$history(), purchaseDate: '2025-07-01', purchasePriceCents: 100000);

    expect($stats->distance_km)->toBe(400)
        ->and($stats->days_owned)->toBe(365)
        ->and(round((float) $stats->km_per_year))->toBe(400.0)
        ->and($stats->total_spend_cents)->toBe(8000)
        ->and($stats->cost_per_km_cents)->toBe(20.0)
        ->and($stats->fuel_cost_per_km_cents)->toBe(10.5)
        ->and($stats->running_cost_per_km_cents)->toBe(12.5)
        ->and($stats->costs_by_category[0]->category)->toBe('Fuel')
        ->and($stats->ownership_cost_cents)->toBe(108000)
        ->and($stats->ownership_cost_per_km_cents)->toBe(270.0);
});

test('a sold vehicle ends on its sale date and recovers the sale price', function () use ($history) {
    $stats = LifetimeStats::compute(...$history(), purchaseDate: '2025-07-01', purchasePriceCents: 100000, soldDate: '2026-07-01', salePriceCents: 90000);

    expect($stats->days_owned)->toBe(365)
        ->and($stats->ownership_cost_cents)->toBe(18000);
});

test('fuel figures use valid intervals and every fill-up price', function () use ($history) {
    $stats = LifetimeStats::compute(...$history(), tankLitres: 20);

    expect($stats->total_litres)->toBe(28.0)
        ->and($stats->fill_up_count)->toBe(3)
        ->and($stats->consumption?->litres_per_100km)->toBe(4.5)
        ->and($stats->best_litres_per_100km)->toBe(4.0)
        ->and($stats->worst_litres_per_100km)->toBe(5.0)
        ->and($stats->average_km_between_fill_ups)->toBe(200.0)
        ->and(round((float) $stats->price_per_litre_cents, 2))->toBe(214.29)
        ->and($stats->cheapest_price_per_litre_cents)->toBe(200.0)
        ->and($stats->dearest_price_per_litre_cents)->toBe(225.0)
        // The three-month average (5 l/100km) wins over the lifetime one.
        ->and($stats->range_km)->toBe(400.0);
});

test('per year rows', function () use ($history) {
    $stats = LifetimeStats::compute(...$history());

    expect($stats->years)->toHaveCount(2)
        ->and($stats->years[0]->year)->toBe(2026)
        ->and($stats->years[0]->km)->toBe(200)
        ->and($stats->years[0]->litres_per_100km)->toBe(5.0)
        ->and($stats->years[0]->spend_cents)->toBe(3000)
        ->and($stats->years[0]->cost_per_km_cents)->toBe(15.0)
        ->and($stats->years[1]->km)->toBe(200);
});

test('missing inputs give no figure instead of zero', function () {
    $stats = LifetimeStats::compute(today: CarbonImmutable::parse('2026-07-01'), startingOdometerKm: 10000);

    expect($stats->days_owned)->toBeNull()
        ->and($stats->cost_per_km_cents)->toBeNull()
        ->and($stats->ownership_cost_cents)->toBeNull()
        ->and($stats->consumption)->toBeNull()
        ->and($stats->price_per_litre_cents)->toBeNull()
        ->and($stats->range_km)->toBeNull()
        ->and($stats->years)->toBe([]);
});

test('every rate uses the spread cost up to now, not what was paid ahead', function () {
    $stats = LifetimeStats::compute(
        today: CarbonImmutable::parse('2026-12-31'),
        startingOdometerKm: 10000,
        // A year of insurance paid in November: 61 of its 365 days are in the past.
        expenses: [statsExpense('2026-11-01', 36500, 'Insurance', fixed: true, from: '2026-11-01', to: '2027-10-31')],
        readings: [['date' => '2026-11-01', 'odometer_km' => 10000], ['date' => '2026-12-31', 'odometer_km' => 11000]],
        purchaseDate: '2026-10-31',
        purchasePriceCents: 100000,
    );

    expect($stats->total_spend_cents)->toBe(36500)
        ->and($stats->cost_to_date_cents)->toBe(6100)
        ->and($stats->cost_per_km_cents)->toBe(6.1)
        ->and($stats->fuel_cost_per_km_cents)->toBe(0.0)
        ->and($stats->running_cost_per_km_cents)->toBe(0.0)
        // 6100 over the 61 days owned, which is just about two months.
        ->and($stats->cost_per_month_cents)->toBe((int) round(6100 / (61 / (365.25 / 12))))
        ->and($stats->ownership_cost_cents)->toBe(106100)
        ->and($stats->ownership_cost_per_km_cents)->toBe(106.1)
        ->and($stats->costs_by_category[0]->amount_cents)->toBe(6100)
        ->and($stats->years)->toHaveCount(1)
        ->and($stats->years[0]->cost_cents)->toBe(6100)
        ->and($stats->years[0]->spend_cents)->toBe(36500)
        ->and($stats->years[0]->cost_per_km_cents)->toBe(6.1);
});

test('monthly costs keep empty months and spread a cover period', function () {
    $months = LifetimeStats::compute(
        today: CarbonImmutable::parse('2027-02-14'),
        startingOdometerKm: 10000,
        expenses: [statsExpense('2026-11-02', 36500, 'Insurance', from: '2026-11-01', to: '2027-10-31')],
        purchaseDate: '2026-09-15',
    )->monthly_costs;

    expect(array_column($months, 'month'))->toBe(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02'])
        ->and(array_column($months, 'paid_cents'))->toBe([0, 0, 36500, 0, 0, 0])
        ->and($months[0]->categories)->toBe([])
        ->and($months[2]->categories[0]->amount_cents)->toBe(3000)
        ->and($months[3]->categories[0]->amount_cents)->toBe(3100);
});

test('monthly costs start early enough for a charge that paid for earlier months', function () {
    $months = LifetimeStats::compute(
        today: CarbonImmutable::parse('2026-07-28'),
        startingOdometerKm: 10000,
        expenses: [statsExpense('2026-07-28', 9100, 'Road tax', from: '2026-04-28', to: '2026-07-27')],
    )->monthly_costs;

    expect($months[0]->month)->toBe('2026-04')
        ->and(array_sum(array_map(fn ($month): int => $month->categories[0]->amount_cents, $months)))->toBe(9100);
});

test('the chart series skip partial fills and average three months per point', function () {
    $partial = [...statsFillUp(3, '2026-03-01', 10300, 3, 600), 'is_full' => false];
    $stats = LifetimeStats::compute(
        today: CarbonImmutable::parse('2026-07-01'),
        startingOdometerKm: 10000,
        fillUps: [
            statsFillUp(1, '2026-01-01', 10000, 10, 2000),
            statsFillUp(2, '2026-02-01', 10200, 8, 1800),
            $partial,
            statsFillUp(4, '2026-04-01', 10400, 7, 1400),
            statsFillUp(5, '2026-06-01', 10600, 6, 1200),
        ],
    );

    expect(array_column($stats->consumption_series, 'date'))->toBe(['2026-02-01', '2026-04-01', '2026-06-01'])
        ->and(array_column($stats->consumption_series, 'litres_per_100km'))->toBe([4.0, 5.0, 3.0])
        // April: 18 l over 400 km. June: February is over three months back.
        ->and(array_column($stats->consumption_series, 'average_3m'))->toBe([4.0, 4.5, 4.0])
        ->and($stats->price_series)->toHaveCount(5)
        ->and($stats->price_series[0]->price_per_litre_cents)->toBe(200.0);
});

test('an estimated value counts against the ownership cost until the vehicle is sold', function () {
    $stats = fn (?string $soldDate, ?int $salePriceCents) => LifetimeStats::compute(
        today: CarbonImmutable::parse('2026-12-14'),
        startingOdometerKm: 10000,
        expenses: [statsExpense('2026-06-01', 10000)],
        readings: [['date' => '2026-12-01', 'odometer_km' => 11000]],
        purchaseDate: '2026-06-01',
        purchasePriceCents: 400000,
        soldDate: $soldDate,
        salePriceCents: $salePriceCents,
        estimatedValueCents: 350000,
    );

    expect($stats(null, null)->ownership_cost_cents)->toBe(60000)
        ->and($stats(null, null)->ownership_cost_per_km_cents)->toBe(60.0)
        ->and($stats('2026-12-10', 300000)->ownership_cost_cents)->toBe(110000);
});
