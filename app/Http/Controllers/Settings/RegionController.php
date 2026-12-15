<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Data\RegionPageData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\RegionUpdateRequest;
use App\Models\User;
use DateTimeZone;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class RegionController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('settings/Region', new RegionPageData(
            timezone: $user->timezone,
            currency: $user->currency,
            timezones: DateTimeZone::listIdentifiers(),
            currencies: array_values(array_filter(config()->array('honk.currencies'), is_string(...))),
        ));
    }

    public function update(RegionUpdateRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->forceFill($request->validated())->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }
}
