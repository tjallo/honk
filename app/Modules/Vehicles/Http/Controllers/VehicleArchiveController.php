<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Ledger\Actions\EndRecurringExpenses;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class VehicleArchiveController extends Controller
{
    public function store(Vehicle $vehicle, EndRecurringExpenses $endRecurring, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        DB::transaction(function () use ($vehicle, $endRecurring): void {
            $vehicle->archived_at = now();
            $vehicle->save();

            $endRecurring->handle($vehicle, Today::date());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle archived.')]);

        return back();
    }

    public function destroy(Vehicle $vehicle, EndRecurringExpenses $endRecurring, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        DB::transaction(function () use ($vehicle, $endRecurring): void {
            $vehicle->archived_at = null;
            $vehicle->save();

            // A sold vehicle can be restored to the list, but its charges stay stopped.
            if ($vehicle->sold_date === null) {
                $endRecurring->undo($vehicle);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle restored.')]);

        return back();
    }
}
