<?php

declare(strict_types=1);

namespace App\Data\Admin;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AdminActivityPageData extends Data
{
    /**
     * @param  list<AuditLogData>  $logs
     * @param  list<string>  $actions
     */
    public function __construct(
        public readonly array $logs,
        public readonly int $page,
        public readonly int $last_page,
        public readonly string $action,
        public readonly array $actions,
    ) {}
}
