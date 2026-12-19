<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelImportPageData extends Data
{
    public function __construct(
        public readonly int $vehicle_id,
        public readonly string $vehicle_name,
        public readonly ?FuelImportPreviewData $preview,
    ) {}
}
