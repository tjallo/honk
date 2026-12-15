<?php

declare(strict_types=1);

use App\Modules\Ledger\Enums\Interval;
use App\Modules\Ledger\Enums\PaidTiming;
use App\Modules\Ledger\RecurringSchedule;
use Carbon\CarbonImmutable;

function dates(string $start, Interval $interval, string $until, ?string $end = null): array
{
    $schedule = new RecurringSchedule(
        CarbonImmutable::parse($start),
        $interval,
        $end === null ? null : CarbonImmutable::parse($end),
    );

    return array_map(fn (CarbonImmutable $date) => $date->toDateString(), $schedule->datesUntil(CarbonImmutable::parse($until)));
}

test('a start on the 31st falls on the last day of short months without drifting', function () {
    expect(dates('2026-01-31', Interval::Monthly, '2026-04-30'))
        ->toBe(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30']);
});

test('every interval steps the right number of months', function (Interval $interval, string $second) {
    expect(dates('2026-01-15', $interval, $second))->toBe(['2026-01-15', $second]);
})->with([
    [Interval::Monthly, '2026-02-15'],
    [Interval::Bimonthly, '2026-03-15'],
    [Interval::Quarterly, '2026-04-15'],
    [Interval::HalfYearly, '2026-07-15'],
    [Interval::Yearly, '2027-01-15'],
]);

test('catching up after downtime returns every missed period', function () {
    expect(dates('2025-11-01', Interval::Monthly, '2026-03-14'))
        ->toBe(['2025-11-01', '2025-12-01', '2026-01-01', '2026-02-01', '2026-03-01']);
});

test('nothing is due before the start or after the end date', function () {
    expect(dates('2026-05-01', Interval::Monthly, '2026-04-30'))->toBe([])
        ->and(dates('2026-01-01', Interval::Monthly, '2026-12-31', end: '2026-03-01'))
        ->toBe(['2026-01-01', '2026-02-01', '2026-03-01']);
});

test('the next date is the first one after the given day, unless ended', function () {
    $open = new RecurringSchedule(CarbonImmutable::parse('2026-01-31'), Interval::Monthly);
    $ended = new RecurringSchedule(CarbonImmutable::parse('2026-01-31'), Interval::Monthly, CarbonImmutable::parse('2026-02-01'));
    $future = new RecurringSchedule(CarbonImmutable::parse('2027-01-01'), Interval::Yearly);

    expect($open->nextAfter(CarbonImmutable::parse('2026-02-28'))?->toDateString())->toBe('2026-03-31')
        ->and($ended->nextAfter(CarbonImmutable::parse('2026-02-01')))->toBeNull()
        ->and($future->nextAfter(CarbonImmutable::parse('2026-03-01'))?->toDateString())->toBe('2027-01-01');
});

function cover(Interval $interval, string $chargeDate, PaidTiming $paid): array
{
    $schedule = new RecurringSchedule(CarbonImmutable::parse($chargeDate), $interval);

    return array_map(fn (CarbonImmutable $date) => $date->toDateString(), $schedule->coverOf(CarbonImmutable::parse($chargeDate), $paid));
}

test('a charge covers the period it starts, or the one that just ended', function () {
    expect(cover(Interval::Quarterly, '2026-07-28', PaidTiming::InAdvance))->toBe(['2026-07-28', '2026-10-27'])
        ->and(cover(Interval::Quarterly, '2026-10-28', PaidTiming::Afterwards))->toBe(['2026-07-28', '2026-10-27'])
        ->and(cover(Interval::Yearly, '2026-11-02', PaidTiming::InAdvance))->toBe(['2026-11-02', '2027-11-01'])
        ->and(cover(Interval::Monthly, '2026-01-31', PaidTiming::InAdvance))->toBe(['2026-01-31', '2026-02-27']);
});
