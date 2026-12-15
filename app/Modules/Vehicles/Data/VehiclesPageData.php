<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehiclesPageData extends Data
{
    /**
     * @param  list<VehicleSummaryData>  $vehicles
     */
    public function __construct(
        public readonly array $vehicles,
        public readonly bool $archived,
    ) {}
}
