<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use App\Modules\Vehicles\Data\VehicleOptionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RecurringPageData extends Data
{
    /**
     * @param  list<RecurringExpenseData>  $recurring_expenses
     * @param  list<CategoryData>  $categories
     * @param  list<VehicleOptionData>  $vehicles
     */
    public function __construct(
        public readonly array $recurring_expenses,
        public readonly array $categories,
        public readonly array $vehicles,
    ) {}
}
