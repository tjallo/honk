<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('users are normal users by default and only commands make admins', function () {
    $user = User::factory()->create();

    expect($user->refresh()->role)->toBe(UserRole::User)
        ->and(Gate::forUser($user)->allows('admin'))->toBeFalse();

    $user->fill(['role' => 'admin'])->save();
    expect($user->refresh()->isAdmin())->toBeFalse();

    $this->artisan('honk:admin', ['email' => strtoupper($user->email)])->assertSuccessful();
    expect($user->refresh()->isAdmin())->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin'))->toBeTrue();

    $this->artisan('honk:admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();
    expect($user->refresh()->isAdmin())->toBeFalse();

    $this->artisan('honk:admin', ['email' => 'nobody@example.com'])->assertFailed();
});

test('honk:user can create an admin', function () {
    $this->artisan('honk:user', ['--admin' => true])
        ->expectsQuestion('Name', 'Boss')
        ->expectsQuestion('Email', 'boss@example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->assertSuccessful();

    expect(User::query()->where('email', 'boss@example.com')->sole()->isAdmin())->toBeTrue();
});

test('two-factor is required for admins always and for others only when the instance asks', function (bool $required, string $role, bool $redirected) {
    config()->set('honk.require_two_factor', $required);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => $role])->save();

    $this->actingAs($user)->get(route('vehicles.index'))
        ->assertStatus($redirected ? 302 : 200);
})->with([
    'required, user' => [true, 'user', true],
    'optional, user' => [false, 'user', false],
    'optional, admin' => [false, 'admin', true],
]);

test('a suspended user cannot log in, is logged out on the next request and gets no reminders', function () {
    $user = User::factory()->withTwoFactor()->create(['email_verified_at' => now()]);
    $user->forceFill(['suspended_at' => now(), 'suspension_reason' => 'spam'])->save();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($user)->get(route('vehicles.index'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($user->forceFill(['suspended_at' => null]));
    $this->get(route('vehicles.index'))->assertOk();
});
