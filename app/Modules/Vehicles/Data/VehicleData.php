<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Enums\FuelType;
use App\Modules\Vehicles\Enums\VehicleType;
use App\Modules\Vehicles\Models\Vehicle;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehicleData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly VehicleType $type,
        public readonly FuelType $fuel_type,
        public readonly ?string $license_plate,
        public readonly int $starting_odometer_km,
        public readonly int $current_odometer_km,
        public readonly bool $is_archived,
        public readonly ?string $make,
        public readonly ?string $model,
        public readonly ?int $year,
        public readonly ?float $tank_litres,
        public readonly ?string $purchase_date,
        public readonly ?int $purchase_price_cents,
        public readonly ?int $estimated_value_cents,
        public readonly ?string $sold_date,
        public readonly ?int $sale_price_cents,
        public readonly ?int $sale_odometer_km,
        /** The attachment whose thumbnail is the cover. */
        public readonly ?int $cover_id,
        public readonly ?int $last_fuel_grade_id,
    ) {}

    public static function fromModel(Vehicle $vehicle): self
    {
        return new self(
            id: $vehicle->id,
            name: $vehicle->name,
            type: $vehicle->type,
            fuel_type: $vehicle->fuel_type,
            license_plate: $vehicle->license_plate,
            starting_odometer_km: $vehicle->starting_odometer_km,
            current_odometer_km: $vehicle->currentOdometerKm(),
            is_archived: $vehicle->archived_at !== null,
            make: $vehicle->make,
            model: $vehicle->model,
            year: $vehicle->year,
            tank_litres: $vehicle->tank_litres === null ? null : (float) $vehicle->tank_litres,
            purchase_date: $vehicle->purchase_date?->toDateString(),
            purchase_price_cents: $vehicle->purchase_price_cents,
            estimated_value_cents: $vehicle->estimated_value_cents,
            sold_date: $vehicle->sold_date?->toDateString(),
            sale_price_cents: $vehicle->sale_price_cents,
            sale_odometer_km: $vehicle->odometerReadings()->where('source_type', Vehicle::SALE_SOURCE)->first()?->odometer_km,
            cover_id: $vehicle->attachments()->where('is_primary', true)->whereNotNull('thumbnail_key')->first()?->id,
            last_fuel_grade_id: $vehicle->lastFuelGradeId(),
        );
    }
}
