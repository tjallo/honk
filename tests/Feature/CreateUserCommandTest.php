<?php

declare(strict_types=1);

use App\Models\User;

test('honk:user creates a verified user with default categories', function () {
    $this->artisan('honk:user')
        ->expectsQuestion('Name', 'Sam')
        ->expectsQuestion('Email', 'Me@Example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->assertSuccessful();

    $user = User::query()->where('email', 'me@example.com')->firstOrFail();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->categories()->pluck('name')->all())
        ->toBe(['Fuel', 'Maintenance', 'Parts', 'Road tax', 'Insurance', 'Inspection', 'Other'])
        ->and($user->categories()->where('is_system', true)->pluck('name')->all())
        ->toBe(['Fuel', 'Maintenance']);
});

test('honk:user rejects a duplicate email', function () {
    User::factory()->create(['email' => 'me@example.com']);

    $this->artisan('honk:user')
        ->expectsQuestion('Name', 'Sam')
        ->expectsQuestion('Email', 'me@example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
});
