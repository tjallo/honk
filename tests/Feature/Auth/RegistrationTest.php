<?php

declare(strict_types=1);

use App\Http\Middleware\GuardRegistration;
use App\Models\User;
use App\Modules\Vehicles\Models\FuelGrade;
use App\Notifications\VerifyEmailQueued;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config()->set('honk.registration', true);
    CarbonImmutable::setTestNow('2026-12-14 12:00:00');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registration(array $overrides = []): array
{
    CarbonImmutable::setTestNow(now()->subSeconds(10));
    $started = GuardRegistration::startedAt();
    CarbonImmutable::setTestNow(now()->addSeconds(10));

    return [
        'name' => 'Sam',
        'email' => 'Sam@Example.com',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
        'terms' => 1,
        'locale' => 'nl',
        'started_at' => $started,
        'website' => '',
        ...$overrides,
    ];
}

test('the register page is closed unless the operator opened it', function () {
    config()->set('honk.registration', false);

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register.store'), registration())->assertNotFound();
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('canRegister', false));
    expect(User::query()->count())->toBe(0);
});

test('the register page and the landing page show when registration is open', function () {
    $this->get(route('register'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/Register')->has('startedAt')->where('turnstileSiteKey', null));
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('canRegister', true));
    $this->get(route('welcome'))->assertInertia(fn (Assert $page) => $page->component('welcome')->where('canRegister', true));
});

test('registering creates an unverified user with default categories and sends a queued verification mail', function () {
    Notification::fake();

    $this->post(route('register.store'), registration())->assertSessionHasNoErrors()->assertRedirect(route('home'));

    $user = User::query()->sole();

    expect($user->email)->toBe('sam@example.com')
        ->and($user->locale)->toBe('nl')
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->categories()->count())->toBe(7)
        ->and($user->fuelGrades()->where('fuel_type', 'petrol')->pluck('name')->all())->toContain('E10 (95)', 'E5 (98)')
        ->and($user->fuelGrades()->where('fuel_type', 'diesel')->pluck('name')->all())->toContain('B7', 'HVO100')
        ->and($user->fuelGrades()->where('fuel_type', 'lpg')->count())->toBe(1)
        ->and($user->fuelGrades()->count())->toBe(count(FuelGrade::defaults()));
    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmailQueued::class);

    $this->get(route('home'))->assertRedirect(route('verification.notice'));
});

test('registering rejects bad input', function (array $input, string $field) {
    $this->post(route('register.store'), registration($input))->assertSessionHasErrors($field);

    expect(User::query()->count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'nope'], 'email'],
    'password mismatch' => [['password_confirmation' => 'other'], 'password'],
    'terms not accepted' => [['terms' => 0], 'terms'],
    'unknown language' => [['locale' => 'xx'], 'locale'],
]);

test('registering rejects a taken or blocked email address', function () {
    User::factory()->create(['email' => 'sam@example.com']);
    config()->set('honk.blocked_email_domains', ['trash.test']);

    $this->post(route('register.store'), registration())->assertSessionHasErrors('email');
    $this->post(route('register.store'), registration(['email' => 'a@Trash.test']))->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

test('bots get nothing created and no hint', function (array $input) {
    $this->post(route('register.store'), registration($input))->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(User::query()->count())->toBe(0);
    $this->assertGuest();
})->with([
    'filled honeypot' => [['website' => 'https://spam.test']],
    'no timestamp' => [['started_at' => '']],
    'tampered timestamp' => [['started_at' => 'abc']],
]);

test('a form that is submitted too fast or too late is a bot', function () {
    CarbonImmutable::setTestNow('2026-12-14 12:00:00');
    $fresh = GuardRegistration::startedAt();
    $this->post(route('register.store'), [...registration(), 'started_at' => $fresh])->assertRedirect(route('login'));

    CarbonImmutable::setTestNow('2026-12-14 12:00:00');
    $old = GuardRegistration::startedAt();
    CarbonImmutable::setTestNow('2026-12-14 15:00:00');
    $this->post(route('register.store'), [...registration(), 'started_at' => $old])->assertRedirect(route('login'));

    expect(User::query()->count())->toBe(0);
});

test('registering is throttled per address', function () {
    RateLimiter::clear('register-hour:127.0.0.1');

    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), registration(['email' => "user{$attempt}@example.com"]));
        auth()->logout();
    }

    $this->post(route('register.store'), registration(['email' => 'sixth@example.com']))->assertStatus(429);
    expect(User::query()->count())->toBe(5);
});

test('turnstile is checked when it is configured, and fails closed', function () {
    config()->set('honk.turnstile', ['site_key' => 'site', 'secret' => 'secret']);
    $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', 'site'));

    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
        ->push(['success' => false])
        ->pushFailedConnection()
        ->push(['success' => true])]);

    $this->post(route('register.store'), registration(['cf-turnstile-response' => 'token']))->assertSessionHasErrors('email');
    $this->post(route('register.store'), registration())->assertSessionHasErrors('email');
    expect(User::query()->count())->toBe(0);

    $this->post(route('register.store'), registration(['cf-turnstile-response' => 'token']))->assertSessionHasNoErrors();
    expect(User::query()->count())->toBe(1);
});

test('guests see the landing page and signed-in users are sent home', function () {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('welcome'));

    $this->actingAs(User::factory()->withTwoFactor()->create())->get('/')->assertRedirect(route('home'));
});

test('unverified accounts are pruned after a week', function () {
    $old = User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
    $recent = User::factory()->unverified()->create(['created_at' => now()->subDays(6)]);
    $verified = User::factory()->create(['created_at' => now()->subDays(30)]);

    $this->artisan('model:prune', ['--model' => [User::class]])->assertSuccessful();

    expect(User::query()->pluck('id')->all())->toBe([$recent->id, $verified->id])
        ->and(User::query()->find($old->id))->toBeNull();
});

test('registering from another timezone picks the timezone and a currency to match', function () {
    $this->post(route('register.store'), registration(['timezone' => 'Mars/Base']))->assertSessionHasErrors('timezone');

    $this->post(route('register.store'), registration(['timezone' => 'Europe/London']));
    expect(User::query()->firstOrFail())->timezone->toBe('Europe/London')->currency->toBe('GBP');
});
