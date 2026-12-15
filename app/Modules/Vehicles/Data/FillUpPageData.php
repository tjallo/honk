<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FillUpPageData extends Data
{
    /**
     * @param  list<VehicleData>  $vehicles
     * @param  list<FuelGradeData>  $fuel_grades
     * @param  list<string>  $stations
     */
    public function __construct(
        public readonly array $vehicles,
        public readonly ?int $vehicle_id,
        public readonly array $fuel_grades,
        public readonly array $stations,
    ) {}
}
