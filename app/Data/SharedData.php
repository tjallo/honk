<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class SharedData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly AuthData $auth,
        public readonly bool $sidebarOpen,
        public readonly bool $uploadsEnabled,
        public readonly int $unreadNotifications,
        public readonly string $locale,
        public readonly string $version,
        public readonly string $repositoryUrl,
    ) {}
}
