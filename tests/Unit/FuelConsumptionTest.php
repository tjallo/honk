<?php

declare(strict_types=1);

use App\Modules\Vehicles\FuelConsumption;
use Carbon\CarbonImmutable;

function fillUp(int $id, int $odometer, float $litres, string $date = '2026-03-01', bool $missed = false, bool $full = true): array
{
    return ['id' => $id, 'date' => $date, 'odometer_km' => $odometer, 'litres' => $litres, 'missed_previous' => $missed, 'is_full' => $full];
}

test('the first fill-up has no figure', function () {
    expect(FuelConsumption::perFillUp([fillUp(1, 1000, 15.0)]))->toBe([]);
});

test('consumption is measured from the previous fill-up by odometer', function () {
    $figures = FuelConsumption::perFillUp([fillUp(2, 1300, 15.0), fillUp(1, 1000, 12.0)]);

    expect(array_keys($figures))->toBe([2])
        ->and($figures[2]->litresPer100Km())->toBe(5.0)
        ->and($figures[2]->kmPerLitre())->toBe(20.0);
});

test('a missed fill-up leaves a gap but the next one counts again', function () {
    $figures = FuelConsumption::perFillUp([
        fillUp(1, 1000, 15.0),
        fillUp(2, 1600, 14.0, missed: true),
        fillUp(3, 1900, 15.0),
    ]);

    expect(array_keys($figures))->toBe([3]);
});

test('the same odometer twice gives no figure', function () {
    expect(FuelConsumption::perFillUp([fillUp(1, 1000, 15.0), fillUp(2, 1000, 2.0)]))->toBe([]);
});

test('the three month average is total litres over total distance', function () {
    $fillUps = [
        fillUp(1, 1000, 10.0, '2025-11-01'),
        fillUp(2, 1100, 50.0, '2025-12-13'), // too old
        fillUp(3, 1300, 8.0, '2026-02-01'),
        fillUp(4, 1400, 7.0, '2026-03-14'),
    ];

    $average = FuelConsumption::recentAverage($fillUps, CarbonImmutable::parse('2026-03-15'));

    expect($average?->litres)->toBe(15.0)
        ->and($average?->distanceKm)->toBe(300)
        ->and($average?->litresPer100Km())->toBe(5.0);
});

test('there is no average without recent figures', function () {
    expect(FuelConsumption::recentAverage([fillUp(1, 1000, 10.0)], CarbonImmutable::parse('2026-03-15')))->toBeNull();
});

test('the latest figure is the one furthest along the odometer', function () {
    $fillUps = [fillUp(3, 1600, 18.0), fillUp(1, 1000, 15.0), fillUp(2, 1300, 15.0), fillUp(4, 1900, 9.0, missed: true)];

    expect(FuelConsumption::latest($fillUps)?->litresPer100Km())->toBe(6.0);
});

test('a partial fill has no figure and its litres count towards the next full one', function () {
    $figures = FuelConsumption::perFillUp([
        fillUp(1, 1000, 15.0),
        fillUp(2, 1200, 5.0, full: false),
        fillUp(3, 1400, 11.0),
    ]);

    expect(array_keys($figures))->toBe([3])
        ->and($figures[3]->litres)->toBe(16.0)
        ->and($figures[3]->distanceKm)->toBe(400);
});

test('after a partial first fill-up there is no figure until the second full one', function () {
    $figures = FuelConsumption::perFillUp([
        fillUp(1, 1000, 5.0, full: false),
        fillUp(2, 1300, 15.0),
        fillUp(3, 1600, 12.0),
    ]);

    expect(array_keys($figures))->toBe([3])
        ->and($figures[3]->litres)->toBe(12.0);
});

test('a gap on a partial fill drops the next full figure but not the one after', function () {
    $figures = FuelConsumption::perFillUp([
        fillUp(1, 1000, 15.0),
        fillUp(2, 1200, 5.0, missed: true, full: false),
        fillUp(3, 1400, 11.0),
        fillUp(4, 1700, 15.0),
    ]);

    expect(array_keys($figures))->toBe([4])
        ->and($figures[4]->litres)->toBe(15.0);
});
