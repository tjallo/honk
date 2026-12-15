<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Reminders\Data\NotificationData;
use App\Modules\Reminders\Data\NotificationsPageData;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class NotificationController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('notifications/index', new NotificationsPageData(
            notifications: array_values($user->notifications()->limit(100)->get()->map(NotificationData::fromModel(...))->all()),
        ));
    }

    public function read(string $notification, #[CurrentUser] User $user): RedirectResponse
    {
        $record = $user->notifications()->findOrFail($notification);
        $record->markAsRead();

        return redirect()->to(NotificationData::fromModel($record)->url);
    }

    public function readAll(#[CurrentUser] User $user): RedirectResponse
    {
        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
