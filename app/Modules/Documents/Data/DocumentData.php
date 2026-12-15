<?php

declare(strict_types=1);

namespace App\Modules\Documents\Data;

use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Models\Document;
use App\Modules\Reminders\Data\ReminderData;
use App\Modules\Vehicles\Data\AttachmentData;
use App\Support\Today;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DocumentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?int $vehicle_id,
        public readonly ?string $vehicle_name,
        public readonly ?string $expires_on,
        public readonly ?string $notes,
        public readonly DocumentStatus $status,
        public readonly ?int $days_left,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
        /** @var list<ReminderData> */
        public readonly array $reminders,
    ) {}

    public static function fromModel(Document $document): self
    {
        $today = Today::date();

        return new self(
            id: $document->id,
            title: $document->title,
            vehicle_id: $document->vehicle_id,
            vehicle_name: $document->vehicle?->name,
            expires_on: $document->expires_on?->toDateString(),
            notes: $document->notes,
            status: DocumentStatus::of($document->expires_on, $today, $document->reminders),
            days_left: $document->expires_on === null ? null : (int) $today->diffInDays($document->expires_on, false),
            attachments: AttachmentData::ready($document->attachments),
            reminders: ReminderData::listOf($document->reminders),
        );
    }
}
