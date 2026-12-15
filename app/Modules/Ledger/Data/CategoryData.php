<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use App\Models\User;
use App\Modules\Ledger\Models\Category;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class CategoryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly bool $is_system,
        public readonly bool $is_fixed,
    ) {}

    /**
     * Sorted by the name the user sees.
     *
     * @return list<self>
     */
    public static function listFor(User $user): array
    {
        $categories = $user->categories()->get()
            ->sortBy(fn (Category $category): string => $category->displayName(), SORT_NATURAL | SORT_FLAG_CASE);

        return array_values($categories->map(self::fromModel(...))->all());
    }

    public static function fromModel(Category $category): self
    {
        return new self($category->id, $category->displayName(), $category->is_system, $category->is_fixed);
    }
}
