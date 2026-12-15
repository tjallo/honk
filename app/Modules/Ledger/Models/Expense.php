<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Models;

use App\Models\User;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $category_id
 * @property int|null $vehicle_id
 * @property int|null $recurring_expense_id
 * @property CarbonImmutable|null $period_date
 * @property CarbonImmutable $date
 * @property int $amount_cents
 * @property string|null $description
 * @property CarbonImmutable|null $covers_from
 * @property CarbonImmutable|null $covers_to
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Category $category
 * @property-read Vehicle|null $vehicle
 */
#[Fillable(['category_id', 'vehicle_id', 'date', 'amount_cents', 'description', 'covers_from', 'covers_to'])]
final class Expense extends Model
{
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
     * @return HasOne<FuelEntry, $this>
     */
    public function fuelEntry(): HasOne
    {
        return $this->hasOne(FuelEntry::class);
    }

    /**
     * @return HasOne<MaintenanceRecord, $this>
     */
    public function maintenanceRecord(): HasOne
    {
        return $this->hasOne(MaintenanceRecord::class);
    }

    /**
     * Which vehicle entry owns this expense. Such expenses are changed through that entry.
     */
    public function source(): ?string
    {
        return match (true) {
            $this->fuelEntry !== null => 'fuel',
            $this->maintenanceRecord !== null => 'maintenance',
            default => null,
        };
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
            'period_date' => 'immutable_date',
            'date' => 'immutable_date',
            'amount_cents' => 'integer',
            'covers_from' => 'immutable_date',
            'covers_to' => 'immutable_date',
        ];
    }
}
