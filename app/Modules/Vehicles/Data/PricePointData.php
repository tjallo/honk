<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class PricePointData extends Data
{
    public function __construct(
        public readonly string $date,
        public readonly float $price_per_litre_cents,
    ) {}
}
