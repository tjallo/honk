<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Models\OdometerReading;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class OdometerReadingData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $date,
        public readonly int $odometer_km,
        public readonly ?string $source_type,
        public readonly ?string $notes,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
    ) {}

    public static function fromModel(OdometerReading $reading): self
    {
        return new self(
            id: $reading->id,
            date: $reading->date->toDateString(),
            odometer_km: $reading->odometer_km,
            source_type: $reading->source_type,
            notes: $reading->notes,
            attachments: AttachmentData::ready($reading->attachments),
        );
    }
}
