<?php

declare(strict_types=1);

namespace App\Modules\Documents\Models;

use App\Models\User;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $vehicle_id
 * @property string $title
 * @property CarbonImmutable|null $expires_on
 * @property string|null $notes
 * @property CarbonImmutable|null $notified_for
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Vehicle|null $vehicle
 */
#[Fillable(['vehicle_id', 'title', 'expires_on', 'notes'])]
final class Document extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return MorphMany<Reminder, $this>
     */
    public function reminders(): MorphMany
    {
        return $this->morphMany(Reminder::class, 'remindable');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->oldest('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_on' => 'immutable_date',
            'notified_for' => 'immutable_date',
        ];
    }
}
