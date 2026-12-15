<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Settings\LocaleUpdateRequest;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

final class LanguageController extends Controller
{
    public function update(LocaleUpdateRequest $request): RedirectResponse
    {
        $locale = Locale::from($request->string('locale')->toString())->value;
        $user = $request->user();

        if ($user instanceof User) {
            $user->forceFill(['locale' => $locale])->save();
        }

        return back()->withCookie(Cookie::make('locale', $locale, 60 * 24 * 365));
    }
}
