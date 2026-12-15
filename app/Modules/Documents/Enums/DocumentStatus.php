<?php

declare(strict_types=1);

namespace App\Modules\Documents\Enums;

use App\Modules\Reminders\Models\Reminder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

enum DocumentStatus: string
{
    case Expired = 'expired';
    case Expiring = 'expiring';
    case Ok = 'ok';
    /** It has no expiry date. */
    case None = 'none';

    /**
     * Expiring starts at the earliest reminder, or 30 days ahead without any.
     *
     * @param  Collection<int, Reminder>  $reminders
     */
    public static function of(?CarbonImmutable $expiresOn, CarbonImmutable $today, Collection $reminders): self
    {
        $expiringFrom = $expiresOn === null ? null : ($reminders
            ->map(fn (Reminder $reminder): CarbonImmutable => $reminder->remindOn($expiresOn))
            ->sort()
            ->first() ?? $expiresOn->subDays(30));

        return match (true) {
            $expiresOn === null => self::None,
            $expiresOn->lessThan($today) => self::Expired,
            $today->greaterThanOrEqualTo($expiringFrom) => self::Expiring,
            default => self::Ok,
        };
    }
}
