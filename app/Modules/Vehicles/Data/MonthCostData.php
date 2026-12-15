<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class MonthCostData extends Data
{
    public function __construct(
        /** "2026-03" */
        public readonly string $month,
        /** @var list<CategoryCostData> spread over the periods the payments cover */
        public readonly array $categories,
        public readonly int $paid_cents,
    ) {}
}
