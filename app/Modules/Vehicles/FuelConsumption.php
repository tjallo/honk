<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use Carbon\CarbonImmutable;

/**
 * A fill-up counts as a full tank unless is_full is false, so its litres are what
 * was used since the previous full one. Litres of partial fill-ups in between are
 * added to the next full fill-up; a partial one has no figure of its own.
 *
 * @phpstan-type FillUp array{id: int, date: string, odometer_km: int, litres: float, missed_previous: bool, is_full: bool}
 */
final class FuelConsumption
{
    /**
     * @param  list<FillUp>  $fillUps
     * @return array<int, Consumption> keyed by fill-up id; fill-ups without a figure are absent
     */
    public static function perFillUp(array $fillUps): array
    {
        usort($fillUps, fn (array $a, array $b): int => [$a['odometer_km'], $a['date'], $a['id']] <=> [$b['odometer_km'], $b['date'], $b['id']]);

        $figures = [];
        $lastFullKm = null; // start of the current segment
        $segmentLitres = 0.0; // partial fills since then
        $segmentValid = false; // false after a gap, or before the first full fill-up

        foreach ($fillUps as $fillUp) {
            if ($fillUp['missed_previous']) {
                $segmentValid = false;
            }

            if (! $fillUp['is_full']) {
                $segmentLitres += $fillUp['litres'];

                continue;
            }

            if ($segmentValid && $fillUp['odometer_km'] > $lastFullKm) {
                $figures[$fillUp['id']] = new Consumption($segmentLitres + $fillUp['litres'], $fillUp['odometer_km'] - $lastFullKm);
            }

            $lastFullKm = $fillUp['odometer_km'];
            $segmentLitres = 0.0;
            $segmentValid = true;
        }

        return $figures;
    }

    /**
     * The figure of the fill-up furthest along the odometer that has one.
     *
     * @param  list<FillUp>  $fillUps
     */
    public static function latest(array $fillUps): ?Consumption
    {
        $figures = self::perFillUp($fillUps);

        return $figures === [] ? null : $figures[array_key_last($figures)];
    }

    /**
     * Total litres over total distance of the given figures.
     *
     * @param  array<int, Consumption>  $figures
     */
    public static function total(array $figures): ?Consumption
    {
        $litres = 0.0;
        $distance = 0;

        foreach ($figures as $figure) {
            $litres += $figure->litres;
            $distance += $figure->distanceKm;
        }

        return $distance > 0 ? new Consumption($litres, $distance) : null;
    }

    /**
     * Total litres over total distance for the fill-ups of the last three months.
     *
     * @param  list<FillUp>  $fillUps
     */
    public static function recentAverage(array $fillUps, CarbonImmutable $today): ?Consumption
    {
        $since = $today->subMonthsNoOverflow(3)->toDateString();
        $recent = array_column(array_filter($fillUps, fn (array $fillUp): bool => $fillUp['date'] >= $since), 'id');

        return self::total(array_intersect_key(self::perFillUp($fillUps), array_flip($recent)));
    }
}
