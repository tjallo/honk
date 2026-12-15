<?php

declare(strict_types=1);

namespace App\Data\Admin;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AdminUsersPageData extends Data
{
    /**
     * @param  list<AdminUserData>  $users
     */
    public function __construct(
        public readonly array $users,
        public readonly int $page,
        public readonly int $last_page,
        public readonly int $total,
        public readonly string $search,
        public readonly string $filter,
        public readonly string $sort,
    ) {}
}
