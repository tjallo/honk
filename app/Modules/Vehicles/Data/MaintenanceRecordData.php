<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\ServiceInterval;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class MaintenanceRecordData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $date,
        public readonly int $odometer_km,
        public readonly string $title,
        public readonly ?int $amount_cents,
        public readonly bool $by_previous_owner,
        /** @var list<int> */
        public readonly array $service_interval_ids,
        /** @var list<string> */
        public readonly array $service_interval_names,
        public readonly ?string $notes,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
    ) {}

    public static function fromModel(MaintenanceRecord $record): self
    {
        return new self(
            id: $record->id,
            date: $record->date?->toDateString(),
            odometer_km: $record->odometer_km,
            title: $record->title,
            amount_cents: $record->expense?->amount_cents,
            by_previous_owner: $record->by_previous_owner,
            service_interval_ids: array_values($record->serviceIntervals->map(fn (ServiceInterval $interval): int => $interval->id)->all()),
            service_interval_names: array_values($record->serviceIntervals->map(fn (ServiceInterval $interval): string => $interval->name)->all()),
            notes: $record->notes,
            attachments: AttachmentData::ready($record->attachments),
        );
    }
}
