<?php

declare(strict_types=1);

namespace App\Data;

use App\Modules\Vehicles\Enums\AttachmentKind;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class StorageKindData extends Data
{
    public function __construct(
        public readonly AttachmentKind $kind,
        public readonly int $count,
        public readonly int $bytes,
    ) {}
}
