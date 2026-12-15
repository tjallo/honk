<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use App\Modules\Vehicles\Data\VehicleOptionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ExpensesPageData extends Data
{
    /**
     * @param  list<ExpenseData>  $expenses
     * @param  list<CategoryData>  $categories
     * @param  list<int>  $years
     * @param  list<VehicleOptionData>  $vehicles
     */
    public function __construct(
        public readonly array $expenses,
        public readonly array $categories,
        public readonly array $vehicles,
        public readonly array $years,
        public readonly ?int $category_id,
        public readonly ?int $year,
        public readonly ?int $vehicle_id,
    ) {}
}
