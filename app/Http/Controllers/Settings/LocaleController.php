<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LocaleUpdateRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

final class LocaleController extends Controller
{
    public function update(LocaleUpdateRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->forceFill($request->validated())->save();

        return back();
    }
}
