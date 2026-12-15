<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use App\Modules\Vehicles\Enums\ServiceLimit;
use App\Modules\Vehicles\Enums\ServiceStatus;
use Carbon\CarbonImmutable;

/**
 * When a service interval is next due: after a distance, a time, or whichever comes first.
 */
final class ServiceDue
{
    /** Due soon once this share of the distance or time is left... */
    private const float DUE_SOON_FRACTION = 0.15;

    /** ...or once it is expected within this many days. */
    private const int DUE_SOON_DAYS = 60;

    private const float DAYS_PER_MONTH = 30.44;

    /**
     * @param  array{date: string|null, odometer_km: int}|null  $lastDone
     * @param  float|null  $kmPerDay  the average, which decides what comes first; null means no estimate
     * @param  list<float>  $recentRates  what the shown estimate ranges over
     */
    public static function compute(
        ?int $everyKm,
        ?int $everyMonths,
        ?array $lastDone,
        int $currentKm,
        CarbonImmutable $today,
        ?float $kmPerDay,
        array $recentRates = [],
    ): ServiceDueResult {
        if ($lastDone === null) {
            return new ServiceDueResult(ServiceStatus::Never);
        }

        $nextDueKm = $remainingKm = $nextDueDate = $remainingDays = $estimateDays = null;
        // The share of each limit that is left.
        $kmLeft = $timeLeft = null;

        if ($everyKm !== null) {
            $nextDueKm = $lastDone['odometer_km'] + $everyKm;
            $remainingKm = $nextDueKm - $currentKm;
            $kmLeft = $remainingKm / $everyKm;

            if ($remainingKm > 0 && $kmPerDay !== null) {
                $estimateDays = (int) ceil($remainingKm / $kmPerDay);
            }
        }

        if ($everyMonths !== null && $lastDone['date'] !== null) {
            $due = CarbonImmutable::parse($lastDone['date'])->addMonthsNoOverflow($everyMonths);
            $nextDueDate = $due->toDateString();
            $remainingDays = (int) $today->startOfDay()->diffInDays($due, false);
            $timeLeft = $remainingDays / ($everyMonths * self::DAYS_PER_MONTH);
        }

        $shares = array_values(array_filter([$kmLeft, $timeLeft], fn (?float $left): bool => $left !== null));

        // Only a time limit, and no date to count from: there is no baseline.
        if ($shares === []) {
            return new ServiceDueResult(ServiceStatus::Never);
        }

        $limit = match (true) {
            $timeLeft === null => ServiceLimit::Distance,
            $kmLeft === null => ServiceLimit::Time,
            $kmLeft <= 0 => ServiceLimit::Distance,
            $timeLeft <= 0 => ServiceLimit::Time,
            $estimateDays !== null => $estimateDays <= $remainingDays ? ServiceLimit::Distance : ServiceLimit::Time,
            default => $kmLeft <= $timeLeft ? ServiceLimit::Distance : ServiceLimit::Time,
        };

        $known = array_filter([$estimateDays, $remainingDays], fn (?int $days): bool => $days !== null);
        $daysUntilDue = $known === [] ? null : min($known);
        $lowest = min($shares);

        $status = match (true) {
            $lowest <= 0 => ServiceStatus::Overdue,
            $lowest <= self::DUE_SOON_FRACTION, $daysUntilDue !== null && $daysUntilDue <= self::DUE_SOON_DAYS => ServiceStatus::DueSoon,
            default => ServiceStatus::Ok,
        };

        [$estimateFrom, $estimateTo] = self::estimate($remainingKm, $today, $recentRates);

        return new ServiceDueResult($status, $nextDueKm, $nextDueDate, $remainingKm, $remainingDays, $estimateFrom, $estimateTo, $limit, $daysUntilDue);
    }

    /**
     * The first and last date on which the distance limit is reached at the recent riding rates.
     *
     * @param  list<float>  $rates
     * @return array{0: string|null, 1: string|null}
     */
    private static function estimate(?int $remainingKm, CarbonImmutable $today, array $rates): array
    {
        if ($remainingKm === null || $remainingKm <= 0 || $rates === []) {
            return [null, null];
        }

        $dates = array_map(fn (float $rate): string => $today->addDays((int) ceil($remainingKm / $rate))->toDateString(), $rates);

        return [min($dates), max($dates)];
    }
}
