<?php

declare(strict_types=1);

namespace App\Data\Admin;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AdminDashboardData extends Data
{
    public function __construct(
        public readonly int $users,
        public readonly int $verified,
        public readonly int $new_7_days,
        public readonly int $new_30_days,
        public readonly int $active_7_days,
        public readonly int $active_30_days,
        public readonly int $suspended,
        public readonly int $vehicles,
        public readonly int $attachments,
        public readonly int $storage_bytes,
        public readonly int $queued_jobs,
        public readonly int $failed_jobs,
        public readonly int $stale_uploads,
        public readonly bool $registration_open,
        public readonly bool $two_factor_required,
    ) {}
}
