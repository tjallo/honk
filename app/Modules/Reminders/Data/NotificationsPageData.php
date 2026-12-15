<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class NotificationsPageData extends Data
{
    public function __construct(
        /** @var list<NotificationData> */
        public readonly array $notifications,
    ) {}
}
