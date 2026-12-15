<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class CategoryCostData extends Data
{
    public function __construct(
        public readonly string $category,
        public readonly int $amount_cents,
    ) {}
}
