<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelImportRowData extends Data
{
    public function __construct(
        public readonly string $date,
        public readonly int $odometer_km,
        public readonly string $litres,
        public readonly int $amount_cents,
        public readonly bool $is_full,
        public readonly ?string $station,
    ) {}
}
