<?php

declare(strict_types=1);

namespace App\Modules\Reminders;

use App\Modules\Reminders\Enums\ReminderUnit;
use Carbon\CarbonImmutable;

final class ReminderCheck
{
    /**
     * The reminders that should fire today for one dated event.
     *
     * @param  list<array{id: int, amount: int, unit: ReminderUnit, notified_for: string|null}>  $reminders
     * @return array{reminders: list<int>, on_the_day: bool} ids of reminders to fire, and whether the event itself fires
     */
    public static function due(?string $eventDate, array $reminders, ?string $itemNotifiedFor, CarbonImmutable $today): array
    {
        $due = ['reminders' => [], 'on_the_day' => false];

        if ($eventDate === null) {
            return $due;
        }

        $event = CarbonImmutable::parse($eventDate);

        foreach ($reminders as $reminder) {
            $from = $reminder['unit']->before($event, $reminder['amount']);

            if ($from->lessThanOrEqualTo($today) && $today->lessThan($event) && $reminder['notified_for'] !== $eventDate) {
                $due['reminders'][] = $reminder['id'];
            }
        }

        $due['on_the_day'] = $event->lessThanOrEqualTo($today) && $itemNotifiedFor !== $eventDate;

        return $due;
    }
}
