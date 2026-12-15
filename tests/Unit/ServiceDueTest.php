<?php

declare(strict_types=1);

use App\Modules\Vehicles\Enums\ServiceLimit;
use App\Modules\Vehicles\Enums\ServiceStatus;
use App\Modules\Vehicles\ServiceDue;
use App\Modules\Vehicles\ServiceDueResult;
use Carbon\CarbonImmutable;

function due(?int $km, ?int $months, ?string $date, int $doneAt, int $current, ?float $rate = null, string $today = '2026-12-14'): ServiceDueResult
{
    return ServiceDue::compute($km, $months, ['date' => $date, 'odometer_km' => $doneAt], $current, CarbonImmutable::parse($today), $rate);
}

test('an interval without a linked record is never logged, not overdue', function () {
    $result = ServiceDue::compute(6000, 12, null, 50000, CarbonImmutable::parse('2026-12-14'), 10.0);

    expect($result->status)->toBe(ServiceStatus::Never)
        ->and($result->nextDueKm)->toBeNull();
});

test('a distance limit goes from ok to due soon to overdue', function (int $current, ServiceStatus $status) {
    expect(due(6000, null, '2026-08-01', 10000, $current)->status)->toBe($status);
})->with([
    'over 15 % left' => [15099, ServiceStatus::Ok],
    '15 % left' => [15100, ServiceStatus::DueSoon],
    'nothing left' => [16000, ServiceStatus::Overdue],
    'past it' => [16001, ServiceStatus::Overdue],
]);

test('a time limit is due soon within 60 days, or 15 % of a long one', function (int $months, string $today, ServiceStatus $status) {
    expect(due(null, $months, '2026-01-01', 10000, 10000, today: $today)->status)->toBe($status);
})->with([
    '61 days left' => [12, '2026-11-01', ServiceStatus::Ok],
    '60 days left' => [12, '2026-11-02', ServiceStatus::DueSoon],
    'the day itself' => [12, '2027-01-01', ServiceStatus::Overdue],
    '15 % of three years is 164 days' => [36, '2028-07-25', ServiceStatus::DueSoon],
]);

test('an expected date within 60 days is due soon, even with plenty of the interval left', function () {
    // 1.480 of 6.000 km left at 891 km a month.
    $result = due(6000, 12, '2026-08-01', 38341, 42861, 4742 / 162);

    expect($result->status)->toBe(ServiceStatus::DueSoon)
        ->and($result->remainingKm)->toBe(1480)
        ->and($result->daysUntilDue)->toBe(51)
        ->and($result->limit)->toBe(ServiceLimit::Distance);
});

test('the limit reached first is named', function () {
    expect(due(20000, 3, '2026-12-01', 10000, 10100, 10.0)->limit)->toBe(ServiceLimit::Time)
        ->and(due(6000, 12, '2025-01-01', 10000, 10100)->limit)->toBe(ServiceLimit::Time)
        ->and(due(6000, 12, '2026-12-01', 10000, 17000)->limit)->toBe(ServiceLimit::Distance);
});

test('a record without a date only has the distance limit', function () {
    $result = due(24000, 36, null, 24000, 30000);

    expect($result->status)->toBe(ServiceStatus::Ok)
        ->and($result->nextDueKm)->toBe(48000)
        ->and($result->nextDueDate)->toBeNull()
        ->and($result->limit)->toBe(ServiceLimit::Distance)
        ->and($result->daysUntilDue)->toBeNull();
});

test('a time interval without a date has no baseline', function () {
    expect(due(null, 12, null, 24000, 40000)->status)->toBe(ServiceStatus::Never);
});

test('the estimate ranges over the recent riding rates', function () {
    $result = ServiceDue::compute(6000, null, ['date' => '2026-08-01', 'odometer_km' => 10000], 15000, CarbonImmutable::parse('2026-12-14'), 20.0, [40.0, 20.0, 25.0]);

    expect($result->estimateFrom)->toBe('2027-01-08')
        ->and($result->estimateTo)->toBe('2027-02-02');
});
