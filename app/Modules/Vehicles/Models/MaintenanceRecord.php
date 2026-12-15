<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Modules\Ledger\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $vehicle_id
 * @property int|null $expense_id
 * @property CarbonImmutable|null $date
 * @property int $odometer_km
 * @property string $title
 * @property string|null $notes
 * @property bool $by_previous_owner
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Vehicle $vehicle
 * @property-read Expense|null $expense
 */
#[Fillable(['date', 'odometer_km', 'title', 'notes', 'by_previous_owner'])]
final class MaintenanceRecord extends Model
{
    /** The odometer_readings.source_type of readings created by maintenance. */
    public const string SOURCE = 'maintenance_record';

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * @return BelongsToMany<ServiceInterval, $this>
     */
    public function serviceIntervals(): BelongsToMany
    {
        return $this->belongsToMany(ServiceInterval::class)->orderBy('name');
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
            'date' => 'immutable_date',
            'odometer_km' => 'integer',
            'by_previous_owner' => 'boolean',
        ];
    }
}
