<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('honk:admin {email} {--revoke : Make the user a normal user again}')]
#[Description('Give a user the admin role, or take it away')]
final class PromoteAdmin extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', strtolower($this->argument('email')))->first();

        if ($user === null) {
            $this->error('There is no user with that email address.');

            return self::FAILURE;
        }

        $role = $this->option('revoke') ? UserRole::User : UserRole::Admin;
        $user->forceFill(['role' => $role])->save();

        $this->info("{$user->email} is now {$role->value}.");

        return self::SUCCESS;
    }
}
