<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * "Today" for the signed-in user, who may live in another timezone than the server.
 */
final class Today
{
    public static function date(): CarbonImmutable
    {
        $user = auth()->user();

        return $user instanceof User ? $user->today() : CarbonImmutable::today();
    }
}
