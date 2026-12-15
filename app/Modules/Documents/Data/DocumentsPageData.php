<?php

declare(strict_types=1);

namespace App\Modules\Documents\Data;

use App\Modules\Vehicles\Data\VehicleOptionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DocumentsPageData extends Data
{
    public function __construct(
        /** @var list<DocumentData> */
        public readonly array $documents,
        /** @var list<VehicleOptionData> */
        public readonly array $vehicles,
    ) {}
}
