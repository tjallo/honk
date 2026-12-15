<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Data\FuelGradeData;
use App\Modules\Vehicles\Data\FuelGradesPageData;
use App\Modules\Vehicles\Http\Requests\FuelGradeRequest;
use App\Modules\Vehicles\Models\FuelGrade;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class FuelGradeController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('settings/FuelGrades', new FuelGradesPageData(
            grades: FuelGradeData::listFor($user),
        ));
    }

    public function store(FuelGradeRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->fuelGrades()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fuel grade added.')]);

        return back();
    }

    public function update(FuelGradeRequest $request, FuelGrade $fuelGrade, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($fuelGrade->user_id === $user->id, 404);

        $fuelGrade->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fuel grade updated.')]);

        return back();
    }

    public function destroy(FuelGrade $fuelGrade, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($fuelGrade->user_id === $user->id, 404);

        if ($fuelGrade->fuelEntries()->exists()) {
            throw ValidationException::withMessages([
                'name' => __('This grade is used by fill-ups. Rename it instead.'),
            ]);
        }

        $fuelGrade->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fuel grade deleted.')]);

        return back();
    }
}
