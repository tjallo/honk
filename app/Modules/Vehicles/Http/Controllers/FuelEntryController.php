<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Actions\LogFuelEntry;
use App\Modules\Vehicles\Data\FillUpPageData;
use App\Modules\Vehicles\Data\FuelGradeData;
use App\Modules\Vehicles\Data\VehicleData;
use App\Modules\Vehicles\Http\Requests\FuelEntryRequest;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class FuelEntryController extends Controller
{
    public function create(Request $request, #[CurrentUser] User $user): Response
    {
        $vehicles = $user->vehicles()->active()->orderBy('name')->get();

        $lastUsed = FuelEntry::query()->whereIn('vehicle_id', $vehicles->modelKeys())->latest('id')->first();
        $selected = $vehicles->find($request->integer('vehicle_id'))
            ?? $vehicles->find($lastUsed?->vehicle_id)
            ?? $vehicles->first();

        return Inertia::render('vehicles/fill-up', new FillUpPageData(
            vehicles: array_values($vehicles->map(VehicleData::fromModel(...))->all()),
            vehicle_id: $selected?->id,
            fuel_grades: FuelGradeData::listFor($user),
            stations: FuelEntry::stationsFor($user),
        ));
    }

    public function store(FuelEntryRequest $request, Vehicle $vehicle, LogFuelEntry $logFuelEntry, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $logFuelEntry->handle($vehicle, $request->fuelEntry());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fill-up logged.')]);

        return to_route('vehicles.show', $vehicle);
    }

    public function update(FuelEntryRequest $request, FuelEntry $fuelEntry, LogFuelEntry $logFuelEntry, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($fuelEntry->vehicle->user_id === $user->id, 404);

        $logFuelEntry->handle($fuelEntry->vehicle, $request->fuelEntry(), $fuelEntry);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fill-up updated.')]);

        return back();
    }

    public function destroy(FuelEntry $fuelEntry, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($fuelEntry->vehicle->user_id === $user->id, 404);

        DB::transaction(function () use ($fuelEntry): void {
            $fuelEntry->vehicle->odometerReadings()
                ->where('source_type', FuelEntry::SOURCE)
                ->where('source_id', $fuelEntry->id)
                ->delete();
            Attachment::discard($fuelEntry->attachments());
            $expense = $fuelEntry->expense;
            $fuelEntry->delete();
            $expense?->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fill-up deleted.')]);

        return back();
    }
}
