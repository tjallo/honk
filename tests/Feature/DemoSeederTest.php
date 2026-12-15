<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DemoSeeder;

test('the demo seeder builds a believable account and refuses production', function () {
    $this->seed(DemoSeeder::class);

    $demo = User::query()->where('email', DemoSeeder::EMAIL)->firstOrFail();
    expect($demo->vehicles()->count())->toBe(2)
        ->and($demo->expenses()->count())->toBeGreaterThan(20)
        ->and($demo->documents()->count())->toBe(1)
        ->and($demo->hasEnabledTwoFactorAuthentication())->toBeTrue();

    $this->app['env'] = 'production';
    expect(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class);
});
