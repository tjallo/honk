<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Ledger\Models\Category;
use App\Modules\Vehicles\Models\FuelGrade;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates the account up front, so that admins can see and delete a pending invitation
 * and the daily prune removes one that is never accepted. Inviting again resends the link.
 */
final class InviteUser
{
    public function handle(User $admin, string $email): void
    {
        $user = DB::transaction(function () use ($admin, $email): User {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $user = new User(['name' => Str::before($email, '@'), 'email' => $email, 'password' => Str::random(64)]);
                $user->locale = $admin->locale;
                $user->invited_at = now();
                $user->save();
                $user->categories()->createMany(Category::DEFAULTS);
                $user->fuelGrades()->createMany(FuelGrade::defaults());
            } else {
                // The prune counts from here, so a new link gets its full lifetime.
                $user->forceFill(['created_at' => now()])->save();
            }

            AuditLog::record($admin, AuditAction::UserInvited, $user);

            return $user;
        });

        $user->notify(new AccountInvitation);
    }
}
