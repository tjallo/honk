<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Consumption;
use App\Modules\Vehicles\Models\FuelEntry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelEntryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $date,
        public readonly ?int $odometer_km,
        public readonly ?float $litres,
        public readonly ?int $amount_cents,
        public readonly bool $is_full,
        public readonly bool $is_draft,
        public readonly bool $missed_previous,
        public readonly ?int $fuel_grade_id,
        public readonly ?string $fuel_grade_name,
        public readonly ?string $station,
        public readonly ?string $notes,
        public readonly ?ConsumptionData $consumption,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
    ) {}

    public static function fromModel(FuelEntry $entry, ?Consumption $consumption): self
    {
        return new self(
            id: $entry->id,
            date: $entry->date->toDateString(),
            odometer_km: $entry->odometer_km,
            litres: $entry->litres === null ? null : (float) $entry->litres,
            amount_cents: $entry->expense->amount_cents ?? $entry->pending_amount_cents,
            is_full: $entry->is_full,
            is_draft: $entry->isDraft(),
            missed_previous: $entry->missed_previous,
            fuel_grade_id: $entry->fuel_grade_id,
            fuel_grade_name: $entry->fuelGrade?->name,
            station: $entry->station,
            notes: $entry->notes,
            consumption: ConsumptionData::fromConsumption($consumption),
            attachments: AttachmentData::ready($entry->attachments),
        );
    }
}
