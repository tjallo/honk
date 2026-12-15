<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-03-14');
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
});

test('home and the vehicles dashboard summarise each active vehicle', function (string $route, string $component) {
    $fuel = $this->user->categories()->create(['name' => 'Fuel', 'is_system' => true]);
    $parts = $this->user->categories()->create(['name' => 'Parts']);
    $vehicle = vehicleFor($this->user);
    vehicleFor($this->user, 'Sold')->forceFill(['archived_at' => now()])->save();
    vehicleFor(User::factory()->create(), 'Theirs');

    foreach ([[10000, '12'], [10300, '15']] as [$odometer, $litres]) {
        $this->post(route('vehicles.fuel-entries.store', $vehicle), [
            'date' => '2026-03-01', 'odometer_km' => $odometer, 'litres' => $litres, 'amount' => '20',
        ]);
    }
    $expense = ['category_id' => $parts->id, 'vehicle_id' => $vehicle->id, 'amount_cents' => 5000];
    $this->user->expenses()->create([...$expense, 'date' => '2026-02-01']);
    $this->user->expenses()->create([...$expense, 'date' => '2025-12-31']);
    foreach (['Later' => '2026-09-01', 'Sooner' => '2026-04-01'] as $description => $start) {
        $this->user->recurringExpenses()->create([
            'category_id' => $parts->id, 'vehicle_id' => $vehicle->id, 'description' => $description,
            'amount_cents' => 100, 'interval' => 'yearly', 'start_date' => $start,
        ]);
    }

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page
        ->component($component)
        ->has('vehicles', 1)
        ->where('vehicles.0.vehicle.current_odometer_km', 10300)
        ->where('vehicles.0.last_consumption.litres_per_100km', 5)
        ->where('vehicles.0.average_consumption.litres_per_100km', 5)
        ->where('vehicles.0.cost_this_year_cents', 9000)
        ->where('vehicles.0.costs_by_category.0', ['category' => 'Parts', 'amount_cents' => 5000])
        ->where('vehicles.0.costs_by_category.1', ['category' => $fuel->name, 'amount_cents' => 4000])
        ->where('vehicles.0.upcoming.0.description', 'Sooner')
        ->where('vehicles.0.upcoming.1.date', '2026-09-01'));
})->with([
    'home' => ['home', 'home'],
    'vehicles' => ['vehicles.index', 'vehicles/index'],
]);

test('the summary shows built-in categories in the user\'s language', function () {
    $this->user->forceFill(['locale' => 'nl'])->save();
    $parts = $this->user->categories()->create(['name' => 'Parts', 'translation_key' => 'parts']);
    $vehicle = vehicleFor($this->user);
    $this->user->expenses()->create(['category_id' => $parts->id, 'vehicle_id' => $vehicle->id, 'amount_cents' => 5000, 'date' => '2026-02-01']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('vehicles.0.costs_by_category.0.category', 'Onderdelen'));
});
