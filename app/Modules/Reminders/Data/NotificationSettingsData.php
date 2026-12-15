<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Data;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class NotificationSettingsData extends Data
{
    public function __construct(
        public readonly bool $notify_mail,
        public readonly string $email,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            notify_mail: $user->notify_mail,
            email: $user->email,
        );
    }
}
