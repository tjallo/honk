<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Actions\RecordVehicleSale;
use App\Modules\Vehicles\Http\Requests\VehicleSaleRequest;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class VehicleSaleController extends Controller
{
    public function store(VehicleSaleRequest $request, Vehicle $vehicle, RecordVehicleSale $recordSale, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $recordSale->handle($vehicle, $request->sale());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle marked as sold.')]);

        return back();
    }

    public function update(VehicleSaleRequest $request, Vehicle $vehicle, RecordVehicleSale $recordSale, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $recordSale->handle($vehicle, $request->sale());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sale updated.')]);

        return back();
    }

    public function destroy(Vehicle $vehicle, RecordVehicleSale $recordSale, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $recordSale->undo($vehicle);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sale undone.')]);

        return back();
    }
}
