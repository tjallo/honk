<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Actions;

use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Stops a vehicle's recurring charges when it is archived or sold, and remembers
 * what they were so that restoring it brings them back.
 */
final class EndRecurringExpenses
{
    public function handle(Vehicle $vehicle, CarbonImmutable $on): void
    {
        DB::transaction(function () use ($vehicle, $on): void {
            $running = $vehicle->recurringExpenses()
                ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhereDate('end_date', '>', $on))
                ->get();

            foreach ($running as $recurring) {
                // Closing twice must not forget the end date from before the first time.
                $before = $this->isStillClosed($recurring) ? $recurring->end_date_before_close : $recurring->end_date;

                $recurring->forceFill(['end_date' => $on, 'closed_on' => $on, 'end_date_before_close' => $before])->save();
            }
        });
    }

    public function undo(Vehicle $vehicle): void
    {
        DB::transaction(function () use ($vehicle): void {
            foreach ($vehicle->recurringExpenses()->whereNotNull('closed_on')->get() as $recurring) {
                // An end date edited by hand since then wins.
                if ($this->isStillClosed($recurring)) {
                    $recurring->end_date = $recurring->end_date_before_close;
                }

                $recurring->forceFill(['closed_on' => null, 'end_date_before_close' => null])->save();
            }
        });
    }

    private function isStillClosed(RecurringExpense $recurring): bool
    {
        return $recurring->closed_on !== null && $recurring->end_date?->equalTo($recurring->closed_on) === true;
    }
}
