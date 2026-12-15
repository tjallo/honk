<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Models\Vehicle;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehicleOptionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly bool $is_archived,
    ) {}

    public static function fromModel(Vehicle $vehicle): self
    {
        return new self($vehicle->id, $vehicle->name, $vehicle->archived_at !== null);
    }
}
