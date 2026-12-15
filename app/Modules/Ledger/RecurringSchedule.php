<?php

declare(strict_types=1);

namespace App\Modules\Ledger;

use App\Modules\Ledger\Enums\Interval;
use App\Modules\Ledger\Enums\PaidTiming;
use Carbon\CarbonImmutable;

/**
 * Period dates are always counted from the start date, never from the previous
 * period, so a start on the 31st does not drift after a short month.
 */
final readonly class RecurringSchedule
{
    public function __construct(
        private CarbonImmutable $start,
        private Interval $interval,
        private ?CarbonImmutable $end = null,
    ) {}

    /**
     * @return list<CarbonImmutable> every period date up to and including $until
     */
    public function datesUntil(CarbonImmutable $until): array
    {
        $dates = [];

        for ($n = 0; ; $n++) {
            $date = $this->period($n);

            if ($date->greaterThan($until) || $this->isPastEnd($date)) {
                return $dates;
            }

            $dates[] = $date;
        }
    }

    public function nextAfter(CarbonImmutable $day): ?CarbonImmutable
    {
        $date = $this->period(count($this->datesUntil($day)));

        return $date->greaterThan($day) && ! $this->isPastEnd($date) ? $date : null;
    }

    /**
     * The period a charge pays for.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function coverOf(CarbonImmutable $chargeDate, PaidTiming $paid): array
    {
        $months = $this->interval->months();

        return $paid === PaidTiming::InAdvance
            ? [$chargeDate, $chargeDate->addMonthsNoOverflow($months)->subDay()]
            : [$chargeDate->subMonthsNoOverflow($months), $chargeDate->subDay()];
    }

    private function period(int $n): CarbonImmutable
    {
        return $this->start->addMonthsNoOverflow($n * $this->interval->months());
    }

    private function isPastEnd(CarbonImmutable $date): bool
    {
        return $this->end !== null && $date->greaterThan($this->end);
    }
}
