<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Modules\Vehicles\Enums\ServiceStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $vehicle_id
 * @property string $name
 * @property int|null $every_km
 * @property int|null $every_months
 * @property string|null $notes
 * @property ServiceStatus|null $notified_status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Vehicle $vehicle
 */
#[Fillable(['name', 'every_km', 'every_months', 'notes'])]
final class ServiceInterval extends Model
{
    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsToMany<MaintenanceRecord, $this>
     */
    public function maintenanceRecords(): BelongsToMany
    {
        return $this->belongsToMany(MaintenanceRecord::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'every_km' => 'integer',
            'every_months' => 'integer',
            'notified_status' => ServiceStatus::class,
        ];
    }
}
