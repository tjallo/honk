<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class YearStatsData extends Data
{
    public function __construct(
        public readonly int $year,
        public readonly ?int $km,
        public readonly float $litres,
        public readonly ?float $litres_per_100km,
        public readonly int $spend_cents,
        public readonly int $cost_cents,
        public readonly ?float $cost_per_km_cents,
    ) {}
}
