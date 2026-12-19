<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\User;
use App\Support\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Both routes are signed: the link in the invitation email is the only way in. */
final class InvitationController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        abort_unless($user->isInvited(), 403);

        return Inertia::render('auth/AcceptInvitation', [
            'email' => $user->email,
            'action' => $request->fullUrl(),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(AcceptInvitationRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isInvited(), 403);

        $timezone = $request->string('timezone')->toString();
        $user->forceFill([
            'name' => $request->string('name')->toString(),
            'password' => $request->string('password')->toString(),
            'locale' => app()->getLocale(),
            'terms_accepted_at' => now(),
            // Following the emailed link proves the address.
            'email_verified_at' => now(),
            ...($timezone === '' ? [] : ['timezone' => $timezone, 'currency' => Region::currencyFor($timezone)]),
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('home');
    }
}
