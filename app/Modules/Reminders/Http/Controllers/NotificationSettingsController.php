<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Reminders\Data\NotificationSettingsData;
use App\Modules\Reminders\Http\Requests\NotificationSettingsRequest;
use App\Modules\Reminders\Notifications\DailyDigest;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class NotificationSettingsController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('settings/Notifications', NotificationSettingsData::fromModel($user));
    }

    public function update(NotificationSettingsRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->update($request->settings());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification settings saved.')]);

        return back();
    }

    public function test(#[CurrentUser] User $user): RedirectResponse
    {
        $digest = new DailyDigest([[
            'title' => 'Test',
            'message' => __('This is a test from Honk'),
            'url' => route('notifications.index', absolute: false),
        ]]);
        $names = array_map(fn (string $channel): string => __('email'), $digest->via($user));

        if ($names === []) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('No channels enabled.')]);

            return back();
        }

        $user->notify($digest);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test sent to: :channels.', ['channels' => implode(', ', $names)])]);

        return back();
    }
}
