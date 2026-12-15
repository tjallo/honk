<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Ledger\Actions\GenerateRecurringExpenses;
use App\Modules\Ledger\Data\CategoryData;
use App\Modules\Ledger\Data\RecurringExpenseData;
use App\Modules\Ledger\Data\RecurringPageData;
use App\Modules\Ledger\Http\Requests\RecurringExpenseRequest;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Data\VehicleOptionData;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class RecurringExpenseController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $recurring = $user->recurringExpenses()->with(['category', 'vehicle', 'attachments', 'reminders'])->orderBy('description')->get();

        return Inertia::render('ledger/recurring', new RecurringPageData(
            recurring_expenses: array_values($recurring->map(RecurringExpenseData::fromModel(...))->all()),
            categories: CategoryData::listFor($user),
            vehicles: array_values($user->vehicles()->orderBy('name')->get()->map(VehicleOptionData::fromModel(...))->all()),
        ));
    }

    public function store(RecurringExpenseRequest $request, GenerateRecurringExpenses $generate, #[CurrentUser] User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $generate, $user): void {
            $recurring = $user->recurringExpenses()->create($request->recurringExpense());
            Reminder::sync($recurring, $request->reminders());

            // Don't make the user wait for the nightly run to see what is already due.
            $generate->handle($recurring);
            $this->recalculateCoverDates($recurring);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurring expense added.')]);

        return back();
    }

    public function update(RecurringExpenseRequest $request, RecurringExpense $recurringExpense, GenerateRecurringExpenses $generate, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($recurringExpense->user_id === $user->id, 404);

        $attributes = $request->recurringExpense();
        DB::transaction(function () use ($request, $recurringExpense, $attributes, $generate): void {
            $recurringExpense->update($attributes);
            Reminder::sync($recurringExpense, $request->reminders());
            $generate->handle($recurringExpense);
            $this->recalculateCoverDates($recurringExpense);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurring expense updated.')]);

        return back();
    }

    public function destroy(RecurringExpense $recurringExpense, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($recurringExpense->user_id === $user->id, 404);

        DB::transaction(function () use ($recurringExpense): void {
            Attachment::discard($recurringExpense->attachments());
            $recurringExpense->reminders()->delete();
            $recurringExpense->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recurring expense deleted.')]);

        return back();
    }

    /** Cover dates follow the settings as they are now, also for what was generated before. */
    private function recalculateCoverDates(RecurringExpense $recurring): void
    {
        foreach ($recurring->expenses()->whereNotNull('period_date')->get() as $expense) {
            if ($expense->period_date === null) {
                continue;
            }

            [$from, $to] = $recurring->schedule()->coverOf($expense->period_date, $recurring->paid);
            $expense->update(['covers_from' => $from, 'covers_to' => $to]);
        }
    }
}
