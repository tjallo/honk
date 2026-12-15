<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Vehicles\Data\DraftFillUpData;
use App\Modules\Vehicles\Data\DueItemData;
use App\Modules\Vehicles\Data\HomePageData;
use App\Modules\Vehicles\Data\VehicleSummaryData;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

final class HomeController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $vehicles = $user->vehicles()->active()->orderBy('name')->get();

        $drafts = FuelEntry::query()->draft()->whereIn('vehicle_id', $vehicles->modelKeys())
            ->with(['vehicle', 'attachments'])->latest('date')->latest('id')->get();

        $today = Today::date();
        $due = array_values($vehicles->flatMap(fn (Vehicle $vehicle): array => DueItemData::forVehicle($vehicle, $today))->all());

        foreach ($user->documents()->with('reminders')->whereNull('vehicle_id')->get() as $document) {
            $item = DueItemData::fromDocument($document, $today);

            if ($item !== null) {
                $due[] = $item;
            }
        }

        return Inertia::render('home', new HomePageData(
            vehicles: array_values($vehicles->map(VehicleSummaryData::fromModel(...))->all()),
            drafts: array_values($drafts->map(DraftFillUpData::fromModel(...))->all()),
            due: DueItemData::sorted($due),
        ));
    }
}
