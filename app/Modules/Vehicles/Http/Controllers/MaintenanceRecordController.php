<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Actions\LogMaintenance;
use App\Modules\Vehicles\Http\Requests\MaintenanceRequest;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class MaintenanceRecordController extends Controller
{
    public function store(MaintenanceRequest $request, Vehicle $vehicle, LogMaintenance $logMaintenance, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $logMaintenance->handle($vehicle, $request->maintenance());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance logged.')]);

        return back();
    }

    public function update(MaintenanceRequest $request, MaintenanceRecord $maintenanceRecord, LogMaintenance $logMaintenance, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($maintenanceRecord->vehicle->user_id === $user->id, 404);

        $logMaintenance->handle($maintenanceRecord->vehicle, $request->maintenance(), $maintenanceRecord);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance updated.')]);

        return back();
    }

    public function destroy(MaintenanceRecord $maintenanceRecord, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($maintenanceRecord->vehicle->user_id === $user->id, 404);

        DB::transaction(function () use ($maintenanceRecord): void {
            $maintenanceRecord->vehicle->odometerReadings()
                ->where('source_type', MaintenanceRecord::SOURCE)
                ->where('source_id', $maintenanceRecord->id)
                ->delete();
            Attachment::discard($maintenanceRecord->attachments());
            $expense = $maintenanceRecord->expense;
            $maintenanceRecord->delete();
            $expense?->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance deleted.')]);

        return back();
    }
}
