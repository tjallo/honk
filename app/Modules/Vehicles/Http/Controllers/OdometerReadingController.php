<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Http\Requests\OdometerReadingRequest;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class OdometerReadingController extends Controller
{
    public function store(OdometerReadingRequest $request, Vehicle $vehicle, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $vehicle->odometerReadings()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reading added.')]);

        return back();
    }

    public function update(OdometerReadingRequest $request, OdometerReading $odometerReading, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureManual($odometerReading, $user);

        $odometerReading->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reading updated.')]);

        return back();
    }

    public function destroy(OdometerReading $odometerReading, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureManual($odometerReading, $user);

        DB::transaction(function () use ($odometerReading): void {
            Attachment::discard($odometerReading->attachments());
            $odometerReading->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reading deleted.')]);

        return back();
    }

    private function ensureManual(OdometerReading $reading, User $user): void
    {
        abort_unless($reading->vehicle->user_id === $user->id, 404);
        abort_if($reading->source_type !== null, 403, __('Edit the entry this reading came from instead.'));
    }
}
