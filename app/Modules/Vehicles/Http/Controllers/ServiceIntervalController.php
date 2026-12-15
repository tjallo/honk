<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Http\Requests\ServiceIntervalRequest;
use App\Modules\Vehicles\Models\ServiceInterval;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ServiceIntervalController extends Controller
{
    public function store(ServiceIntervalRequest $request, Vehicle $vehicle, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $vehicle->serviceIntervals()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Interval added.')]);

        return back();
    }

    public function update(ServiceIntervalRequest $request, ServiceInterval $serviceInterval, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($serviceInterval->vehicle->user_id === $user->id, 404);

        $serviceInterval->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Interval updated.')]);

        return back();
    }

    public function destroy(ServiceInterval $serviceInterval, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($serviceInterval->vehicle->user_id === $user->id, 404);

        $serviceInterval->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Interval deleted.')]);

        return back();
    }
}
