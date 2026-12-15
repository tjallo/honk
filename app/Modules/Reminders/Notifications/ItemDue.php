<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Notifications;

use Illuminate\Notifications\Notification;

final class ItemDue extends Notification
{
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly ?string $vehicleName,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, title: string, message: string, url: string, vehicle_name: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'vehicle_name' => $this->vehicleName,
        ];
    }
}
