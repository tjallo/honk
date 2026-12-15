<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Models\FuelEntry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DraftFillUpData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $vehicle_id,
        public readonly string $vehicle_name,
        public readonly string $date,
        public readonly int $photo_count,
    ) {}

    public static function fromModel(FuelEntry $entry): self
    {
        return new self(
            id: $entry->id,
            vehicle_id: $entry->vehicle_id,
            vehicle_name: $entry->vehicle->name,
            date: $entry->date->toDateString(),
            photo_count: count(AttachmentData::ready($entry->attachments)),
        );
    }
}
