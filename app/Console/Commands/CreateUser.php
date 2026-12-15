<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\UserRole;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('honk:user {--admin : Give the user the admin role}')]
#[Description('Create a verified user and seed their default categories')]
final class CreateUser extends Command
{
    public function handle(CreateNewUser $action): int
    {
        $name = text('Name', required: true);
        $email = text('Email', required: true);
        $password = password('Password', required: true);

        try {
            $user = $action->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
                'terms' => true,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'role' => $this->option('admin') ? UserRole::Admin : UserRole::User,
        ])->save();

        $this->info("User {$user->email} created. Set up two-factor authentication at first login.");

        return self::SUCCESS;
    }
}
