<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Today;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * The photo-first flow: an empty fill-up to hang the photos on.
 */
final class FuelDraftController extends Controller
{
    public function store(Vehicle $vehicle, #[CurrentUser] User $user): JsonResponse
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        $entry = $vehicle->fuelEntries()->make(['date' => Today::date(), 'is_full' => true]);
        $entry->fuel_grade_id = $vehicle->lastFuelGradeId();
        $entry->save();

        return response()->json(['id' => $entry->id], 201);
    }
}
