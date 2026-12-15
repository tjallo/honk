<?php

declare(strict_types=1);

namespace App\Modules\Ledger;

use Carbon\CarbonImmutable;

final class CostSpread
{
    /**
     * Splits an amount over the months its cover period touches, by days. Rounding is
     * cumulative so the parts always add up to the amount exactly.
     *
     * @return array<string, int> cents keyed by 'Y-m'
     */
    public static function byMonth(int $amountCents, string $date, ?string $coversFrom, ?string $coversTo): array
    {
        if ($coversFrom === null || $coversTo === null) {
            return [substr($date, 0, 7) => $amountCents];
        }

        $from = CarbonImmutable::parse($coversFrom);
        $to = CarbonImmutable::parse($coversTo);
        $totalDays = (int) $from->diffInDays($to) + 1;

        $parts = [];
        $daysSoFar = 0;
        $allocated = 0;

        for ($start = $from; $start <= $to; $start = $end->addDay()) {
            $end = $start->endOfMonth()->startOfDay()->min($to);
            $daysSoFar += (int) $start->diffInDays($end) + 1;
            $part = (int) round($amountCents * $daysSoFar / $totalDays) - $allocated;
            $parts[$start->format('Y-m')] = $part;
            $allocated += $part;
        }

        return $parts;
    }
}
