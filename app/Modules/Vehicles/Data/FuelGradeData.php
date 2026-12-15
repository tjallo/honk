<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Models\User;
use App\Modules\Vehicles\Enums\FuelType;
use App\Modules\Vehicles\Models\FuelGrade;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelGradeData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?FuelType $fuel_type,
        public readonly bool $in_use,
    ) {}

    /**
     * @return list<self>
     */
    public static function listFor(User $user): array
    {
        return array_values($user->fuelGrades()->withExists('fuelEntries')->orderBy('fuel_type')->orderBy('name')->get()
            ->map(fn (FuelGrade $grade): self => new self($grade->id, $grade->name, $grade->fuel_type, (bool) $grade->getAttribute('fuel_entries_exists')))
            ->all());
    }
}
