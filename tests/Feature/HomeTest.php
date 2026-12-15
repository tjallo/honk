<?php

declare(strict_types=1);

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('users without two factor are sent to set it up', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertRedirect(route('security.edit'));
});

test('users with two factor can visit home', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('home'))
        ->assertOk();
});
