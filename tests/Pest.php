<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function vehicleFor(User $user, string $name = 'V-Strom'): Vehicle
{
    return $user->vehicles()->create([
        'name' => $name,
        'type' => 'motorcycle',
        'fuel_type' => 'petrol',
        'starting_odometer_km' => 10000,
    ]);
}
