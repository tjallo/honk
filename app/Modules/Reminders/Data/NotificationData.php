<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Data;

use Illuminate\Notifications\DatabaseNotification;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class NotificationData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly ?string $vehicle_name,
        public readonly string $created_at,
        public readonly bool $read,
    ) {}

    public static function fromModel(DatabaseNotification $notification): self
    {
        /** @var array{title: string, message: string, url: string, vehicle_name: string|null} $data */
        $data = $notification->data;

        return new self(
            id: $notification->id,
            title: $data['title'],
            message: $data['message'],
            url: $data['url'],
            vehicle_name: $data['vehicle_name'],
            created_at: $notification->created_at?->toIso8601String() ?? '',
            read: $notification->read_at !== null,
        );
    }
}
