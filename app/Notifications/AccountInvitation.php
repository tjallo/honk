<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

final class AccountInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public const int VALID_DAYS = 7;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => config()->string('honk.queues.mail')];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You are invited to Honk'))
            ->line(__('You have been invited to create an account on Honk.'))
            ->action(__('Accept invitation'), URL::temporarySignedRoute('invitation.show', now()->addDays(self::VALID_DAYS), ['user' => $notifiable->id]))
            ->line(__('This link is valid for :count days.', ['count' => self::VALID_DAYS]));
    }
}
