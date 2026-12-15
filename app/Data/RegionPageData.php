<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RegionPageData extends Data
{
    /**
     * @param  list<string>  $timezones
     * @param  list<string>  $currencies
     */
    public function __construct(
        public readonly string $timezone,
        public readonly string $currency,
        public readonly array $timezones,
        public readonly array $currencies,
    ) {}
}
