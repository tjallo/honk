<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FuelGradesPageData extends Data
{
    /**
     * @param  list<FuelGradeData>  $grades
     */
    public function __construct(
        public readonly array $grades,
    ) {}
}
