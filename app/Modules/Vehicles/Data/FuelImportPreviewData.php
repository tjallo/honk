<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelImportPreviewData extends Data
{
    /**
     * @param  list<string>  $headers
     * @param  array<string, int|null>  $mapping
     * @param  list<FuelImportRowData>  $sample
     * @param  list<FuelImportErrorData>  $errors
     */
    public function __construct(
        public readonly array $headers,
        public readonly array $mapping,
        public readonly string $date_format,
        public readonly int $ready,
        public readonly int $duplicates,
        public readonly int $invalid,
        public readonly array $sample,
        public readonly array $errors,
    ) {}
}
