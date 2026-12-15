<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class HomePageData extends Data
{
    /**
     * @param  list<VehicleSummaryData>  $vehicles
     * @param  list<DraftFillUpData>  $drafts
     * @param  list<DueItemData>  $due
     */
    public function __construct(
        public readonly array $vehicles,
        public readonly array $drafts,
        public readonly array $due,
    ) {}
}
