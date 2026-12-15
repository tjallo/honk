<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Actions;

use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creates the expense for every period that is due and does not exist yet, which
 * also catches up after downtime.
 */
final class GenerateRecurringExpenses
{
    public function handle(?RecurringExpense $only = null): void
    {
        DB::transaction(function () use ($only): void {
            $recurring = $only === null ? RecurringExpense::query()->with('user')->get() : collect([$only]);

            foreach ($recurring as $recurringExpense) {
                $today = $recurringExpense->user?->today() ?? CarbonImmutable::today();
                $covered = $recurringExpense->expenses()->get(['period_date'])
                    ->map(fn (Expense $expense): ?string => $expense->period_date?->toDateString())
                    ->all();

                foreach ($recurringExpense->schedule()->datesUntil($today) as $date) {
                    if (in_array($date->toDateString(), $covered, true)) {
                        continue;
                    }

                    [$coversFrom, $coversTo] = $recurringExpense->schedule()->coverOf($date, $recurringExpense->paid);

                    (new Expense)->forceFill([
                        'user_id' => $recurringExpense->user_id,
                        'category_id' => $recurringExpense->category_id,
                        'vehicle_id' => $recurringExpense->vehicle_id,
                        'recurring_expense_id' => $recurringExpense->id,
                        'period_date' => $date,
                        'date' => $date,
                        'covers_from' => $coversFrom,
                        'covers_to' => $coversTo,
                        'amount_cents' => $recurringExpense->amount_cents,
                        'description' => $recurringExpense->description,
                    ])->save();
                }
            }
        });
    }
}
