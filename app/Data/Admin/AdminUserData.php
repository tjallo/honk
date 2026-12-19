<?php

declare(strict_types=1);

namespace App\Data\Admin;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AdminUserData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly bool $verified,
        public readonly bool $invited,
        public readonly bool $two_factor,
        public readonly ?string $suspended_at,
        public readonly ?string $suspension_reason,
        public readonly int $vehicles_count,
        public readonly int $storage_used_bytes,
        public readonly int $storage_quota_bytes,
        public readonly bool $has_quota_override,
        public readonly ?string $last_active_at,
        public readonly string $created_at,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            role: $user->role->value,
            verified: $user->email_verified_at !== null,
            invited: $user->isInvited(),
            two_factor: $user->hasEnabledTwoFactorAuthentication(),
            suspended_at: $user->suspended_at?->toIso8601String(),
            suspension_reason: $user->suspension_reason,
            vehicles_count: (int) $user->vehicles_count,
            storage_used_bytes: (int) $user->storage_used,
            storage_quota_bytes: $user->storageQuotaBytes(),
            has_quota_override: $user->storage_quota_bytes !== null,
            last_active_at: $user->last_active_at?->toIso8601String(),
            created_at: $user->created_at?->toIso8601String() ?? '',
        );
    }
}
