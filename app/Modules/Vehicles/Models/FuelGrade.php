<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Models\User;
use App\Modules\Vehicles\Enums\FuelType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property FuelType|null $fuel_type
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'fuel_type'])]
final class FuelGrade extends Model
{
    /**
     * What every user starts with, per fuel type. A grade without a fuel type (made before this list
     * existed, or on purpose) is offered for every vehicle.
     *
     * @var array<string, list<string>>
     */
    public const array DEFAULTS = [
        'petrol' => ['E10 (95)', 'E5 (95)', 'E5 (98)', 'E5 (100)'],
        'diesel' => ['B7', 'B10', 'HVO100', 'Premium diesel'],
        'lpg' => ['Autogas'],
    ];

    /**
     * @return list<array{name: string, fuel_type: string}>
     */
    public static function defaults(): array
    {
        $grades = [];

        foreach (self::DEFAULTS as $fuelType => $names) {
            foreach ($names as $name) {
                $grades[] = ['name' => $name, 'fuel_type' => $fuelType];
            }
        }

        return $grades;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fuel_type' => FuelType::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<FuelEntry, $this>
     */
    public function fuelEntries(): HasMany
    {
        return $this->hasMany(FuelEntry::class);
    }
}
