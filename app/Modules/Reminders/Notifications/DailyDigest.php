<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class DailyDigest extends Notification
{
    /**
     * @param  list<array{title: string, message: string, url: string}>  $items
     */
    public function __construct(public readonly array $items) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        $channels = [];

        if ($notifiable->notify_mail) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(User $notifiable): MailMessage
    {
        $count = count($this->items);
        $mail = (new MailMessage)->subject(trans_choice('Honk: :count reminder|Honk: :count reminders', $count));

        foreach ($this->items as $item) {
            $mail->line($item['message']);
        }

        return $mail->action(__('Open Honk'), route('notifications.index'));
    }
}
