<?php

declare(strict_types=1);

namespace App\Data\Admin;

use App\Data\StorageKindData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AdminUserPageData extends Data
{
    /**
     * @param  list<StorageKindData>  $kinds
     * @param  list<AuditLogData>  $activity
     */
    public function __construct(
        public readonly AdminUserData $user,
        public readonly string $locale,
        public readonly int $expenses_count,
        public readonly int $documents_count,
        public readonly int $attachments_count,
        public readonly ?string $terms_accepted_at,
        public readonly array $kinds,
        public readonly array $activity,
        public readonly bool $is_self,
    ) {}
}
