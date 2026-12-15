<?php

declare(strict_types=1);

use App\Modules\Reminders\Enums\ReminderUnit;
use App\Modules\Reminders\ReminderCheck;
use Carbon\CarbonImmutable;

/**
 * @return array{reminders: list<int>, on_the_day: bool}
 */
function checkOn(string $today, string $event = '2027-03-31', ?string $reminded = null, ?string $itemReminded = null, int $amount = 1, ReminderUnit $unit = ReminderUnit::Months): array
{
    return ReminderCheck::due($event, [['id' => 7, 'amount' => $amount, 'unit' => $unit, 'notified_for' => $reminded]], $itemReminded, CarbonImmutable::parse($today));
}

test('a reminder fires from its day until the event, once per event date', function () {
    expect(checkOn('2027-02-27')['reminders'])->toBe([])
        // A month before 31-03 is the last day of February, not a day in March.
        ->and(checkOn('2027-02-28')['reminders'])->toBe([7])
        // Also when the job missed a day.
        ->and(checkOn('2027-03-05')['reminders'])->toBe([7])
        ->and(checkOn('2027-03-05', reminded: '2027-03-31')['reminders'])->toBe([])
        // The next charge of a recurring item.
        ->and(checkOn('2027-04-01', event: '2027-04-30', reminded: '2027-03-31')['reminders'])->toBe([7])
        ->and(checkOn('2027-03-31')['reminders'])->toBe([]);
});

test('days and weeks count back from the event', function () {
    expect(checkOn('2027-03-17', amount: 2, unit: ReminderUnit::Weeks)['reminders'])->toBe([7])
        ->and(checkOn('2027-03-16', amount: 2, unit: ReminderUnit::Weeks)['reminders'])->toBe([])
        ->and(checkOn('2027-03-28', amount: 3, unit: ReminderUnit::Days)['reminders'])->toBe([7]);
});

test('the event itself fires once, and nothing fires without a date', function () {
    expect(checkOn('2027-03-30')['on_the_day'])->toBeFalse()
        ->and(checkOn('2027-03-31')['on_the_day'])->toBeTrue()
        ->and(checkOn('2027-04-02')['on_the_day'])->toBeTrue()
        ->and(checkOn('2027-03-31', itemReminded: '2027-03-31')['on_the_day'])->toBeFalse()
        ->and(ReminderCheck::due(null, [], null, CarbonImmutable::parse('2027-01-01')))->toBe(['reminders' => [], 'on_the_day' => false]);
});
