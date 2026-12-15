<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuditAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property int|null $subject_id
 * @property string|null $subject_label
 * @property AuditAction $action
 * @property array<string, mixed>|null $meta
 * @property CarbonImmutable $created_at
 * @property-read User|null $actor
 */
#[Fillable(['actor_id', 'subject_id', 'subject_label', 'action', 'meta'])]
final class AuditLog extends Model
{
    use Prunable;

    public const null UPDATED_AT = null;

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function record(User $actor, AuditAction $action, ?User $subject = null, array $meta = []): void
    {
        self::query()->create([
            'actor_id' => $actor->id,
            'subject_id' => $subject?->id,
            'subject_label' => $subject?->email,
            'action' => $action,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * Logs are kept for two years.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subYears(2));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['action' => AuditAction::class, 'meta' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
