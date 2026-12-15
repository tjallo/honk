<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class UpcomingExpenseData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $description,
        public readonly string $date,
        public readonly int $amount_cents,
    ) {}
}
