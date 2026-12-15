<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Enums;

use Carbon\CarbonImmutable;

enum ReminderUnit: string
{
    case Days = 'days';
    case Weeks = 'weeks';
    case Months = 'months';

    public function before(CarbonImmutable $event, int $amount): CarbonImmutable
    {
        return match ($this) {
            self::Days => $event->subDays($amount),
            self::Weeks => $event->subWeeks($amount),
            self::Months => $event->subMonthsNoOverflow($amount),
        };
    }

    /** "1 month", "2 weeks". */
    public function label(int $amount): string
    {
        return match ($this) {
            self::Days => trans_choice(':count day|:count days', $amount),
            self::Weeks => trans_choice(':count week|:count weeks', $amount),
            self::Months => trans_choice(':count month|:count months', $amount),
        };
    }
}
