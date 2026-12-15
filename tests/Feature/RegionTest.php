<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

test('the region can be changed and bad values are refused', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user);

    $this->get(route('region.edit'))->assertInertia(fn (Assert $page) => $page->component('settings/Region')
        ->where('timezone', 'Europe/Amsterdam')->where('currency', 'EUR')->has('timezones')->has('currencies'));

    $this->patch(route('region.update'), ['timezone' => 'America/New_York', 'currency' => 'USD'])->assertSessionHasNoErrors();
    expect($user->refresh())->timezone->toBe('America/New_York')->currency->toBe('USD');

    $this->patch(route('region.update'), ['timezone' => 'Mars/Base', 'currency' => 'USD'])->assertSessionHasErrors('timezone');
    $this->patch(route('region.update'), ['timezone' => 'Europe/London', 'currency' => 'XXX'])->assertSessionHasErrors('currency');
    expect($user->refresh()->timezone)->toBe('America/New_York');
});

test('today follows the user\'s timezone and the user is shared with the page', function () {
    CarbonImmutable::setTestNow('2026-12-14 23:30:00');
    $user = User::factory()->withTwoFactor()->create(['timezone' => 'Pacific/Auckland', 'currency' => 'GBP']);

    expect($user->today()->toDateString())->toBe('2026-12-15')
        ->and(User::factory()->make()->today()->toDateString())->toBe('2026-12-14');

    $this->actingAs($user)->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.currency', 'GBP')->where('auth.user.timezone', 'Pacific/Auckland'));
});

test('amounts in messages use the recipient\'s currency', function () {
    expect(Format::money(123456))->toBe("€\u{00A0}1.234,56")
        ->and(Format::money(-5000, 'USD'))->toBe("$\u{00A0}-50,00")
        ->and(Format::money(100, 'CHF'))->toBe("CHF\u{00A0}1,00");
});
