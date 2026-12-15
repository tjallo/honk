<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Ledger\Data\CategoryData;
use App\Modules\Ledger\Data\ExpenseData;
use App\Modules\Ledger\Data\RecurringExpenseData;
use App\Modules\Vehicles\Data\AttachmentData;
use App\Modules\Vehicles\Data\ConsumptionData;
use App\Modules\Vehicles\Data\FuelEntryData;
use App\Modules\Vehicles\Data\FuelGradeData;
use App\Modules\Vehicles\Data\MaintenanceRecordData;
use App\Modules\Vehicles\Data\OdometerReadingData;
use App\Modules\Vehicles\Data\ServiceIntervalData;
use App\Modules\Vehicles\Data\VehicleData;
use App\Modules\Vehicles\Data\VehicleShowData;
use App\Modules\Vehicles\Data\VehiclesPageData;
use App\Modules\Vehicles\Data\VehicleStatsData;
use App\Modules\Vehicles\Data\VehicleSummaryData;
use App\Modules\Vehicles\FuelConsumption;
use App\Modules\Vehicles\Http\Requests\VehicleRequest;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class VehicleController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $archived = $request->boolean('archived');
        $query = $user->vehicles()->orderBy('name');
        $archived ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at');

        return Inertia::render('vehicles/index', new VehiclesPageData(
            vehicles: array_values($query->get()->map(VehicleSummaryData::fromModel(...))->all()),
            archived: $archived,
        ));
    }

    public function show(Vehicle $vehicle, #[CurrentUser] User $user): Response
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $fillUps = $vehicle->fillUps();
        $consumption = FuelConsumption::perFillUp($fillUps);
        $fuelEntries = $vehicle->fuelEntries()->with(['expense', 'attachments', 'fuelGrade'])
            // Drafts first: they are waiting to be finished.
            ->orderByRaw('expense_id is null desc')->latest('date')->latest('odometer_km')->latest('id')->get();
        $maintenance = $vehicle->maintenanceRecords()->with(['expense', 'attachments', 'serviceIntervals'])->latest('date')->latest('odometer_km')->latest('id')->get();
        $recurring = $vehicle->recurringExpenses()->with(['category', 'vehicle', 'attachments', 'reminders'])->orderBy('description')->get();
        $readings = $vehicle->odometerReadings()->with('attachments')->latest('date')->latest('odometer_km')->latest('id')->get();
        $expenses = $vehicle->expenses()->with(['category', 'vehicle', 'fuelEntry', 'maintenanceRecord', 'attachments'])->latest('date')->latest('id')->get();
        $categories = $user->categories()->orderBy('name')->get();

        return Inertia::render('vehicles/show', new VehicleShowData(
            vehicle: VehicleData::fromModel($vehicle),
            fuel_entries: array_values($fuelEntries->map(fn (FuelEntry $entry): FuelEntryData => FuelEntryData::fromModel($entry, $consumption[$entry->id] ?? null))->all()),
            average_consumption: ConsumptionData::fromConsumption(FuelConsumption::recentAverage($fillUps, Today::date())),
            maintenance_records: array_values($maintenance->map(MaintenanceRecordData::fromModel(...))->all()),
            recurring_expenses: array_values($recurring->map(RecurringExpenseData::fromModel(...))->all()),
            readings: array_values($readings->map(OdometerReadingData::fromModel(...))->all()),
            expenses: array_values($expenses->map(ExpenseData::fromModel(...))->all()),
            categories: array_values($categories->map(CategoryData::fromModel(...))->all()),
            stats: VehicleStatsData::fromModel($vehicle),
            attachments: AttachmentData::ready($vehicle->attachments()->oldest('id')->get()),
            fuel_grades: FuelGradeData::listFor($user),
            stations: FuelEntry::stationsFor($user),
            service_intervals: ServiceIntervalData::listFor($vehicle, Today::date()),
        ));
    }

    public function store(VehicleRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $limit = config()->integer('honk.limits.vehicles');

        if ($user->vehicles()->count() >= $limit) {
            throw ValidationException::withMessages(['name' => trans_choice('You have reached the limit of :count vehicle.|You have reached the limit of :count vehicles.', $limit)]);
        }

        $vehicle = $user->vehicles()->create($request->vehicle());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle added.')]);

        return to_route('vehicles.show', $vehicle);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $vehicle->update($request->vehicle());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle updated.')]);

        return back();
    }

    public function destroy(Vehicle $vehicle, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        DB::transaction(function () use ($vehicle): void {
            Attachment::discard($vehicle->allAttachments());
            // These have no foreign key to cascade along.
            foreach ([...$vehicle->documents, ...$vehicle->recurringExpenses] as $item) {
                $item->reminders()->delete();
            }
            // Readings, expenses and everything else linked to it cascade in the database.
            $vehicle->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vehicle deleted.')]);

        return to_route('vehicles.index');
    }
}
