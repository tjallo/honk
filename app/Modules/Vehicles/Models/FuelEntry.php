<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $vehicle_id
 * @property int|null $expense_id
 * @property CarbonImmutable $date
 * @property int|null $odometer_km
 * @property string|null $litres
 * @property bool $missed_previous
 * @property bool $is_full
 * @property int|null $pending_amount_cents
 * @property int|null $fuel_grade_id
 * @property string|null $station
 * @property string|null $notes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Vehicle $vehicle
 * @property-read Expense|null $expense
 * @property-read FuelGrade|null $fuelGrade
 */
#[Fillable(['date', 'odometer_km', 'litres', 'missed_previous', 'is_full', 'pending_amount_cents', 'fuel_grade_id', 'station', 'notes'])]
final class FuelEntry extends Model
{
    /** The odometer_readings.source_type of readings created by a fill-up. */
    public const string SOURCE = 'fuel_entry';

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
     * @return BelongsTo<FuelGrade, $this>
     */
    public function fuelGrade(): BelongsTo
    {
        return $this->belongsTo(FuelGrade::class);
    }

    /** A fill-up saved at the pump, still missing what it needs to count. */
    public function isDraft(): bool
    {
        return $this->odometer_km === null || $this->litres === null || $this->expense_id === null;
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function complete(Builder $query): void
    {
        $query->whereNotNull('odometer_km')->whereNotNull('litres')->whereNotNull('expense_id');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->whereNull('expense_id');
    }

    /**
     * Stations of this user's fill-ups, most recently used first.
     *
     * @return list<string>
     */
    public static function stationsFor(User $user): array
    {
        return array_values(self::query()
            ->whereIn('vehicle_id', $user->vehicles()->select('id'))
            ->whereNotNull('station')
            ->groupBy('station')
            ->orderByRaw('max(date) desc, max(id) desc')
            ->limit(50)
            ->get(['station'])
            ->map(fn (self $entry): string => (string) $entry->station)
            ->all());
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
            'litres' => 'decimal:3',
            'missed_previous' => 'boolean',
            'is_full' => 'boolean',
            'pending_amount_cents' => 'integer',
        ];
    }
}
