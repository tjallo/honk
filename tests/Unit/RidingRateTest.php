<?php

declare(strict_types=1);

use App\Modules\Vehicles\RidingRate;
use Carbon\CarbonImmutable;

/**
 * @param  array<string, int>  $points
 */
function rate(array $points): ?float
{
    return RidingRate::perDay(
        array_map(fn (string $date, int $km): array => ['date' => $date, 'odometer_km' => $km], array_keys($points), $points),
        CarbonImmutable::parse('2026-12-14'),
    );
}

test('it averages from the first point to today', function () {
    expect(rate(['2026-12-01' => 5000, '2026-09-05' => 1000]))->toBe(40.0);
});

test('under 30 days of data or without distance there is no rate', function () {
    expect(rate(['2026-11-20' => 1000, '2026-12-14' => 2000]))->toBeNull()
        ->and(rate(['2026-01-01' => 1000, '2026-12-14' => 1000]))->toBeNull()
        ->and(rate([]))->toBeNull();
});

/**
 * @param  array<string, int>  $points
 * @return list<float>
 */
function rates(array $points): array
{
    return RidingRate::rates(
        array_map(fn (string $date, int $km): array => ['date' => $date, 'odometer_km' => $km], array_keys($points), $points),
        CarbonImmutable::parse('2026-12-14'),
    );
}

test('each window starts at its latest old-enough point', function () {
    // 90 days: since 2026-09-15; 365 days: since 2025-12-14; lifetime: since 2024-12-14.
    expect(rates(['2024-12-14' => 0, '2025-12-14' => 3650, '2026-09-15' => 9000, '2026-12-14' => 9900]))
        ->toBe([10.0, 17.123, 13.562]);
});

test('windows without an old enough point fall back to the earliest one', function () {
    expect(rates(['2026-10-15' => 1000, '2026-12-14' => 1600]))->toBe([10.0]);
});

test('a window without distance is left out', function () {
    expect(rates(['2026-01-01' => 1000, '2026-09-01' => 4000, '2026-12-14' => 4000]))->toHaveCount(1)
        ->and(rates(['2026-01-01' => 1000, '2026-12-14' => 1000]))->toBe([]);
});
