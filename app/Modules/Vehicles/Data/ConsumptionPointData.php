<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ConsumptionPointData extends Data
{
    public function __construct(
        public readonly string $date,
        public readonly float $litres_per_100km,
        public readonly ?float $average_3m,
    ) {}
}
