<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Models;

use App\Models\User;
use App\Modules\Ledger\Enums\Interval;
use App\Modules\Ledger\Enums\PaidTiming;
use App\Modules\Ledger\RecurringSchedule;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $category_id
 * @property int|null $vehicle_id
 * @property string $description
 * @property int $amount_cents
 * @property Interval $interval
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable|null $end_date
 * @property PaidTiming $paid
 * @property CarbonImmutable|null $closed_on
 * @property CarbonImmutable|null $end_date_before_close
 * @property CarbonImmutable|null $notified_for
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Category $category
 * @property-read Vehicle|null $vehicle
 */
#[Fillable(['category_id', 'vehicle_id', 'description', 'amount_cents', 'interval', 'start_date', 'end_date', 'paid'])]
final class RecurringExpense extends Model
{
    /** @var array<string, string> */
    protected $attributes = ['paid' => 'in_advance'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function schedule(): RecurringSchedule
    {
        return new RecurringSchedule($this->start_date, $this->interval, $this->end_date);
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
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'interval' => Interval::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'paid' => PaidTiming::class,
            'notified_for' => 'immutable_date',
            'closed_on' => 'immutable_date',
            'end_date_before_close' => 'immutable_date',
        ];
    }
}
