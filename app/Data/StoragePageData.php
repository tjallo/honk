<?php

declare(strict_types=1);

namespace App\Data;

use App\Modules\Vehicles\Data\AttachmentData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class StoragePageData extends Data
{
    /**
     * @param  list<StorageKindData>  $kinds
     * @param  list<AttachmentData>  $largest
     */
    public function __construct(
        public readonly int $used_bytes,
        public readonly int $quota_bytes,
        public readonly array $kinds,
        public readonly array $largest,
    ) {}
}
