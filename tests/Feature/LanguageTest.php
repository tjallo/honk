<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a guest can pick a language and keeps it', function () {
    $this->post(route('language.update'), ['locale' => 'nl'])->assertRedirect()->assertCookie('locale', 'nl');

    $this->withCookie('locale', 'nl')->withHeader('Accept-Language', 'en')->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'nl'));
});

test('without a choice the browser language decides, and a bad cookie is ignored', function () {
    $this->withHeader('Accept-Language', 'nl')->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('locale', 'nl'));
    $this->withCookie('locale', 'xx')->withHeader('Accept-Language', 'en')->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('an unknown language is rejected', function () {
    $this->post(route('language.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('a signed-in user saves the language on the account', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->post(route('language.update'), ['locale' => 'nl'])->assertRedirect();

    expect($user->fresh()->locale)->toBe('nl');
});
