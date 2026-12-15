<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LegalPageData extends Data
{
    /**
     * @param  list<array{heading: string, body: list<string>}>  $sections
     */
    public function __construct(
        public readonly string $title,
        public readonly string $updated,
        public readonly array $sections,
    ) {}
}
