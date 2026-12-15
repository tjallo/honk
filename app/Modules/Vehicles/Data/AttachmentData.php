<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AttachmentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly AttachmentKind $kind,
        public readonly string $mime_type,
        public readonly int $size_bytes,
        public readonly string $added_on,
        public readonly bool $has_thumbnail,
        public readonly bool $is_primary,
    ) {}

    public static function fromModel(Attachment $attachment): self
    {
        return new self(
            id: $attachment->id,
            name: $attachment->original_name,
            kind: $attachment->kind,
            mime_type: $attachment->mime_type,
            size_bytes: $attachment->size_bytes,
            added_on: $attachment->created_at?->toDateString() ?? '',
            has_thumbnail: $attachment->thumbnail_key !== null,
            is_primary: $attachment->is_primary,
        );
    }

    /**
     * Only finished uploads are shown.
     *
     * @param  Collection<int, Attachment>  $attachments
     * @return list<self>
     */
    public static function ready(Collection $attachments): array
    {
        return array_values($attachments
            ->filter(fn (Attachment $attachment): bool => $attachment->status === AttachmentStatus::Ready)
            ->map(self::fromModel(...))
            ->all());
    }
}
