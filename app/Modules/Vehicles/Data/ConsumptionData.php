<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Consumption;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ConsumptionData extends Data
{
    public function __construct(
        public readonly float $litres_per_100km,
        public readonly float $km_per_litre,
    ) {}

    public static function fromConsumption(?Consumption $consumption): ?self
    {
        return $consumption === null ? null : new self($consumption->litresPer100Km(), $consumption->kmPerLitre());
    }
}
