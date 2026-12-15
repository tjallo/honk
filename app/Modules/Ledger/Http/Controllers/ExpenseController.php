<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Ledger\Data\CategoryData;
use App\Modules\Ledger\Data\ExpenseData;
use App\Modules\Ledger\Data\ExpensesPageData;
use App\Modules\Ledger\Http\Requests\ExpenseFilterRequest;
use App\Modules\Ledger\Http\Requests\ExpenseRequest;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Data\VehicleOptionData;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ExpenseController extends Controller
{
    public function index(ExpenseFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $categoryId = $request->categoryId();
        $year = $request->year();
        $vehicleId = $request->vehicleId();

        $query = $user->expenses()->with(['category', 'vehicle', 'fuelEntry', 'maintenanceRecord', 'attachments'])->latest('date')->latest('id');

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        if ($vehicleId !== null) {
            $query->where('vehicle_id', $vehicleId);
        }

        if ($year !== null) {
            $query->whereYear('date', $year);
        }

        $years = $user->expenses()->get(['date'])
            ->map(fn (Expense $expense): int => $expense->date->year)
            ->unique()
            ->sortDesc();

        return Inertia::render('ledger/expenses', new ExpensesPageData(
            expenses: array_values($query->get()->map(ExpenseData::fromModel(...))->all()),
            categories: CategoryData::listFor($user),
            vehicles: array_values($user->vehicles()->orderBy('name')->get()->map(VehicleOptionData::fromModel(...))->all()),
            years: array_values($years->all()),
            category_id: $categoryId,
            year: $year,
            vehicle_id: $vehicleId,
        ));
    }

    public function store(ExpenseRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->expenses()->create($request->expenseAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Expense added.')]);

        return back();
    }

    public function update(ExpenseRequest $request, Expense $expense, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureEditable($expense, $user);

        $expense->update($request->expenseAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Expense updated.')]);

        return back();
    }

    public function destroy(Expense $expense, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureEditable($expense, $user);

        DB::transaction(function () use ($expense): void {
            Attachment::discard($expense->attachments());
            $expense->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Expense deleted.')]);

        return back();
    }

    private function ensureEditable(Expense $expense, User $user): void
    {
        abort_unless($expense->user_id === $user->id, 404);
        abort_if($expense->source() !== null, 403, __('Edit the vehicle entry this expense belongs to instead.'));
    }
}
