<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $translation_key set on the built-in categories only
 * @property bool $is_system
 * @property bool $is_fixed
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'translation_key', 'is_system', 'is_fixed'])]
final class Category extends Model
{
    /** @var list<array{name: string, translation_key: string, is_system: bool, is_fixed?: bool}> */
    public const array DEFAULTS = [
        ['name' => 'Fuel', 'translation_key' => 'fuel', 'is_system' => true],
        ['name' => 'Maintenance', 'translation_key' => 'maintenance', 'is_system' => true],
        ['name' => 'Parts', 'translation_key' => 'parts', 'is_system' => false],
        ['name' => 'Road tax', 'translation_key' => 'road_tax', 'is_system' => false, 'is_fixed' => true],
        ['name' => 'Insurance', 'translation_key' => 'insurance', 'is_system' => false, 'is_fixed' => true],
        ['name' => 'Inspection', 'translation_key' => 'inspection', 'is_system' => false],
        ['name' => 'Other', 'translation_key' => 'other', 'is_system' => false],
    ];

    public function displayName(): string
    {
        return $this->translation_key === null
            ? $this->name
            : __("categories.{$this->translation_key}");
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<RecurringExpense, $this>
     */
    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_fixed' => 'boolean',
        ];
    }
}
