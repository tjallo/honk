<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\ResetPasswordQueued;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    RateLimiter::clear('login-ip:127.0.0.1');
});

function turnstileOn(): void
{
    config()->set('honk.turnstile', ['site_key' => 'site', 'secret' => 'secret']);
}

test('login and the reset form get the Turnstile site key only when it is configured', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', null));
    turnstileOn();
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', 'site'));
    $this->get(route('password.request'))->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', 'site'));
});

test('login and reset requests need a passing Turnstile when it is configured, and fail closed', function () {
    turnstileOn();
    Notification::fake();
    $user = User::factory()->create(['password' => 'a-long-password']);
    $answer = ['success' => false];
    Http::fake(['challenges.cloudflare.com/*' => function () use (&$answer) {
        return $answer instanceof Throwable ? throw $answer : Http::response($answer);
    }]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-long-password', 'cf-turnstile-response' => 'x'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post(route('password.email'), ['email' => $user->email, 'cf-turnstile-response' => 'x'])->assertSessionHasErrors('email');
    Notification::assertNothingSent();

    $answer = new RuntimeException('down');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-long-password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $answer = ['success' => true];
    $this->post(route('password.email'), ['email' => $user->email, 'cf-turnstile-response' => 'ok'])->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPasswordQueued::class);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-long-password', 'cf-turnstile-response' => 'ok'])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

test('nothing changes for login without Turnstile', function () {
    Http::preventStrayRequests();
    $user = User::factory()->create(['password' => 'a-long-password']);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-long-password'])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

test('one address cannot try logins without end, whichever email it uses', function () {
    foreach (range(1, 20) as $i) {
        $this->post(route('login.store'), ['email' => "nobody{$i}@example.com", 'password' => 'wrong-password-here'])->assertStatus(302);
    }

    $this->post(route('login.store'), ['email' => 'nobody99@example.com', 'password' => 'wrong-password-here'])->assertStatus(429);
});

test('reset requests are capped per email and per address', function () {
    Notification::fake();
    $user = User::factory()->create();

    // Laravel's own broker already refuses a second mail within a minute; the cap counts the attempts.
    foreach (range(1, 3) as $i) {
        $this->post(route('password.email'), ['email' => strtoupper($user->email)])->assertStatus(302);
    }
    $this->post(route('password.email'), ['email' => $user->email])->assertStatus(429);
    Notification::assertSentTo($user, ResetPasswordQueued::class);

    // Other emails from the same address, until the address runs out too (the refused request counted).
    foreach (range(1, 6) as $i) {
        $this->post(route('password.email'), ['email' => "someone{$i}@example.com"])->assertStatus(302);
    }
    $this->post(route('password.email'), ['email' => 'someone7@example.com'])->assertStatus(429);
});

test('an account is limited in how many verification mails it can ask for', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    // Fortify's own limit is per minute; this one is per hour, so only ours can stop the sixth.
    foreach (range(1, 5) as $i) {
        $this->post(route('verification.send'))->assertStatus(302);
        $this->travel(2)->minutes();
    }
    $this->post(route('verification.send'))->assertStatus(429);
});

test('the notification test mail is limited per account', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user);

    foreach (range(1, 5) as $i) {
        $this->post(route('notification-settings.test'))->assertStatus(302);
    }
    $this->post(route('notification-settings.test'))->assertStatus(429);
});
