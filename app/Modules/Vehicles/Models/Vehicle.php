<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\Enums\FuelType;
use App\Modules\Vehicles\Enums\VehicleType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property VehicleType $type
 * @property string|null $license_plate
 * @property FuelType $fuel_type
 * @property int $starting_odometer_km
 * @property string|null $make
 * @property string|null $model
 * @property int|null $year
 * @property string|null $tank_litres
 * @property CarbonImmutable|null $purchase_date
 * @property int|null $purchase_price_cents
 * @property int|null $estimated_value_cents
 * @property CarbonImmutable|null $sold_date
 * @property int|null $sale_price_cents
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'name', 'type', 'license_plate', 'fuel_type', 'starting_odometer_km', 'make', 'model', 'year',
    'tank_litres', 'purchase_date', 'purchase_price_cents', 'estimated_value_cents', 'sold_date', 'sale_price_cents',
])]
final class Vehicle extends Model
{
    /** The odometer_readings.source_type of the reading taken at a sale. */
    public const string SALE_SOURCE = 'sale';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OdometerReading, $this>
     */
    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<FuelEntry, $this>
     */
    public function fuelEntries(): HasMany
    {
        return $this->hasMany(FuelEntry::class);
    }

    /**
     * @return HasMany<MaintenanceRecord, $this>
     */
    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    /**
     * @return HasMany<ServiceInterval, $this>
     */
    public function serviceIntervals(): HasMany
    {
        return $this->hasMany(ServiceInterval::class)->orderBy('name');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Every file of the vehicle and of the records that are deleted along with it.
     *
     * @return Builder<Attachment>
     */
    public function allAttachments(): Builder
    {
        $owners = [
            'vehicle' => [$this->id],
            'fuel_entry' => $this->fuelEntries()->pluck('id')->all(),
            'maintenance_record' => $this->maintenanceRecords()->pluck('id')->all(),
            'odometer_reading' => $this->odometerReadings()->pluck('id')->all(),
            'expense' => $this->expenses()->pluck('id')->all(),
            'recurring_expense' => $this->recurringExpenses()->pluck('id')->all(),
            'document' => $this->documents()->pluck('id')->all(),
        ];

        return Attachment::query()->where(function (Builder $query) use ($owners): void {
            foreach ($owners as $type => $ids) {
                $query->orWhere(fn (Builder $q) => $q->where('attachable_type', $type)->whereIn('attachable_id', $ids));
            }
        });
    }

    /**
     * @return HasMany<RecurringExpense, $this>
     */
    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class);
    }

    /**
     * @return list<array{id: int, date: string, odometer_km: int, litres: float, missed_previous: bool, is_full: bool}>
     */
    public function fillUps(): array
    {
        return array_values($this->fuelEntries()->complete()->get()->map(fn (FuelEntry $entry): array => [
            'id' => $entry->id,
            'date' => $entry->date->toDateString(),
            'odometer_km' => (int) $entry->odometer_km,
            'litres' => (float) $entry->litres,
            'missed_previous' => $entry->missed_previous,
            'is_full' => $entry->is_full,
        ])->all());
    }

    /** The grade of the newest fill-up that has one, the default for the next. */
    public function lastFuelGradeId(): ?int
    {
        return $this->fuelEntries()->whereNotNull('fuel_grade_id')->latest('date')->latest('id')->first()?->fuel_grade_id;
    }

    public function currentOdometerKm(): int
    {
        $highest = $this->odometerReadings()->max('odometer_km');

        return max($this->starting_odometer_km, is_numeric($highest) ? (int) $highest : 0);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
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
            'type' => VehicleType::class,
            'fuel_type' => FuelType::class,
            'starting_odometer_km' => 'integer',
            'year' => 'integer',
            'tank_litres' => 'decimal:2',
            'purchase_date' => 'immutable_date',
            'purchase_price_cents' => 'integer',
            'estimated_value_cents' => 'integer',
            'sold_date' => 'immutable_date',
            'sale_price_cents' => 'integer',
            'archived_at' => 'immutable_datetime',
        ];
    }
}
