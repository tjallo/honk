<?php

declare(strict_types=1);

namespace App\Data\Admin;

use App\Models\AuditLog;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AuditLogData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $action,
        public readonly string $label,
        public readonly ?string $actor,
        public readonly ?string $subject,
        public readonly ?string $detail,
        public readonly string $created_at,
    ) {}

    public static function fromModel(AuditLog $log): self
    {
        $detail = $log->meta['reason'] ?? $log->meta['megabytes'] ?? null;

        return new self(
            id: $log->id,
            action: $log->action->value,
            label: $log->action->label(),
            actor: $log->actor?->email,
            subject: $log->subject_label,
            detail: is_scalar($detail) ? (string) $detail : null,
            created_at: $log->created_at->toIso8601String(),
        );
    }
}
