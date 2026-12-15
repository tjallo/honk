<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a user can switch language', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->patch(route('locale.update'), ['locale' => 'nl'])->assertSessionHasNoErrors();

    expect($user->refresh()->locale)->toBe('nl');

    $this->get(route('appearance.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'nl')->has('translations_nl'));
});

test('an unknown language is rejected', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->patch(route('locale.update'), ['locale' => 'de'])->assertSessionHasErrors('locale');

    expect($user->refresh()->locale)->toBe('en');
});

test('a guest gets the browser language', function (string $header, string $locale) {
    $this->withHeader('Accept-Language', $header)->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', $locale));
})->with([
    ['nl-NL,nl;q=0.9', 'nl'],
    ['de-DE', 'en'],
]);

test('error pages use the user\'s language', function (string $url) {
    $user = User::factory()->withTwoFactor()->create(['locale' => 'nl']);

    $this->actingAs($user)->get($url)->assertNotFound()->assertSee('Niet gevonden');
})->with(['/nonsense', '/vehicles/999999']);
