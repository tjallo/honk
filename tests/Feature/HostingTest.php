<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('pages carry security headers and a nonce based content security policy', function () {
    $guest = $this->get(route('welcome'));
    $guest->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
    expect($guest->headers->get('Content-Security-Policy-Report-Only'))->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9+\\/=_-]+'/")
        ->and($guest->headers->get('Content-Security-Policy-Report-Only'))->toContain("frame-ancestors 'none'")->not->toContain('cloudflare');

    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user)->get(route('vehicles.index'))->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    config()->set('honk.csp_mode', 'enforce');
    expect($this->get(route('login'))->headers->has('Content-Security-Policy'))->toBeTrue();
});

test('the file store is allowed in the policy and Turnstile only on the register page', function () {
    config()->set('filesystems.disks.s3_public.endpoint', 'https://files.example.test');
    config()->set('honk.registration', true);
    config()->set('honk.turnstile.site_key', 'key');

    expect($this->get(route('login'))->headers->get('Content-Security-Policy-Report-Only'))->toContain('connect-src \'self\' https://files.example.test')->not->toContain('cloudflare')
        ->and($this->get(route('register'))->headers->get('Content-Security-Policy-Report-Only'))->toContain('https://challenges.cloudflare.com');
});

test('the health check reports ok, and fails generically when jobs are stuck', function () {
    $this->getJson(route('health'))->assertOk()->assertExactJson(['status' => 'ok']);

    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subHour()->getTimestamp(), 'created_at' => now()->subHour()->getTimestamp()]);
    $this->getJson(route('health'))->assertStatus(503)->assertExactJson(['status' => 'error']);
});

test('everything a browser does is limited per user', function () {
    config()->set('honk.limits.requests_per_minute', 3);
    $user = User::factory()->withTwoFactor()->create();

    foreach (range(1, 3) as $ignored) {
        $this->actingAs($user)->get(route('vehicles.index'))->assertOk();
    }

    $this->actingAs($user)->get(route('vehicles.index'))->assertStatus(429);
    $this->actingAs(User::factory()->withTwoFactor()->create())->get(route('vehicles.index'))->assertOk();
});
