<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use Carbon\CarbonImmutable;

final class RidingRate
{
    private const int MINIMUM_DAYS = 30;

    /**
     * Average km per day since the first point, the same figure as "per month" on the
     * overview. Null with under 30 days of data or no distance.
     *
     * @param  list<array{date: string, odometer_km: int}>  $points  readings plus the purchase point
     */
    public static function perDay(array $points, CarbonImmutable $today): ?float
    {
        if ($points === []) {
            return null;
        }

        usort($points, fn (array $a, array $b): int => [$a['date'], $a['odometer_km']] <=> [$b['date'], $b['odometer_km']]);

        $days = (int) CarbonImmutable::parse($points[0]['date'])->diffInDays($today->startOfDay(), false);
        $distance = max(array_column($points, 'odometer_km')) - $points[0]['odometer_km'];

        return $days >= self::MINIMUM_DAYS && $distance > 0 ? $distance / $days : null;
    }

    /**
     * km per day over the last 90 days, the last 365 days and since the first point. A window
     * is left out when it has under 30 days of data or no distance.
     *
     * @param  list<array{date: string, odometer_km: int}>  $points  readings plus the purchase point
     * @return list<float>
     */
    public static function rates(array $points, CarbonImmutable $today): array
    {
        if ($points === []) {
            return [];
        }

        usort($points, fn (array $a, array $b): int => [$a['date'], $a['odometer_km']] <=> [$b['date'], $b['odometer_km']]);
        $highest = max(array_column($points, 'odometer_km'));
        $rates = [];

        foreach ([90, 365, null] as $window) {
            $start = $points[0];

            if ($window !== null) {
                $since = $today->subDays($window)->toDateString();
                $older = array_filter($points, fn (array $point): bool => $point['date'] <= $since);
                $start = $older === [] ? $start : $older[array_key_last($older)];
            }

            $days = (int) CarbonImmutable::parse($start['date'])->diffInDays($today->startOfDay(), false);
            $distance = $highest - $start['odometer_km'];

            if ($days >= self::MINIMUM_DAYS && $distance > 0) {
                $rates[] = round($distance / $days, 3);
            }
        }

        return array_values(array_unique($rates));
    }
}
