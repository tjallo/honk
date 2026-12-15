<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class CategoriesPageData extends Data
{
    /**
     * @param  list<CategoryData>  $categories
     */
    public function __construct(
        public readonly array $categories,
    ) {}
}
