<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\Vehicle;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
});

function vehicleInput(array $overrides = []): array
{
    return [
        'name' => 'V-Strom',
        'type' => 'motorcycle',
        'license_plate' => 'MX-123-A',
        'fuel_type' => 'petrol',
        'starting_odometer_km' => 12000,
        ...$overrides,
    ];
}

test('index separates active and archived vehicles', function () {
    vehicleFor($this->user);
    $old = vehicleFor($this->user, 'Old');
    $old->forceFill(['archived_at' => now()])->save();
    vehicleFor(User::factory()->create(), 'Theirs');

    $this->get(route('vehicles.index'))->assertInertia(fn (Assert $page) => $page
        ->component('vehicles/index')
        ->has('vehicles', 1)
        ->where('vehicles.0.vehicle.name', 'V-Strom'));

    $this->get(route('vehicles.index', ['archived' => 1]))->assertInertia(fn (Assert $page) => $page
        ->has('vehicles', 1)
        ->where('vehicles.0.vehicle.name', 'Old'));
});

test('show uses the highest reading as current odometer', function () {
    $vehicle = vehicleFor($this->user);
    $vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 15000]);
    $vehicle->odometerReadings()->create(['date' => '2026-02-01', 'odometer_km' => 14000]);

    $this->get(route('vehicles.show', $vehicle))->assertInertia(fn (Assert $page) => $page
        ->component('vehicles/show')
        ->where('vehicle.current_odometer_km', 15000)
        ->has('readings', 2));

    $this->get(route('vehicles.show', vehicleFor(User::factory()->create())))->assertNotFound();
});

test('a vehicle can be created', function () {
    $this->post(route('vehicles.store'), vehicleInput())->assertSessionHasNoErrors();

    expect($this->user->vehicles()->sole()->currentOdometerKm())->toBe(12000);
});

test('creating a vehicle rejects bad input', function () {
    $this->post(route('vehicles.store'), vehicleInput([
        'name' => '',
        'type' => 'boat',
        'fuel_type' => 'coal',
        'starting_odometer_km' => -1,
    ]))->assertSessionHasErrors(['name', 'type', 'fuel_type', 'starting_odometer_km']);

    expect(Vehicle::query()->count())->toBe(0);
});

test('a vehicle can be updated, but not someone else\'s', function () {
    $mine = vehicleFor($this->user);
    $theirs = vehicleFor(User::factory()->create(), 'Theirs');

    $this->put(route('vehicles.update', $mine), vehicleInput(['name' => 'DL650']))->assertSessionHasNoErrors();
    $this->put(route('vehicles.update', $mine), vehicleInput(['name' => '']))->assertSessionHasErrors('name');
    $this->put(route('vehicles.update', $theirs), vehicleInput())->assertNotFound();

    expect($mine->refresh()->name)->toBe('DL650')
        ->and($theirs->refresh()->name)->toBe('Theirs');
});

test('a vehicle can be archived and restored', function () {
    $vehicle = vehicleFor($this->user);
    $theirs = vehicleFor(User::factory()->create());

    $this->post(route('vehicles.archive.store', $vehicle));
    expect($vehicle->refresh()->archived_at)->not->toBeNull();

    $this->delete(route('vehicles.archive.destroy', $vehicle));
    expect($vehicle->refresh()->archived_at)->toBeNull();

    $this->post(route('vehicles.archive.store', $theirs))->assertNotFound();
    $this->delete(route('vehicles.archive.destroy', $theirs))->assertNotFound();
});

test('restoring a vehicle brings back the charges that archiving stopped', function () {
    $this->travelTo('2026-12-14');
    $vehicle = vehicleFor($this->user);
    $category = $this->user->categories()->create(['name' => 'Parking']);
    $charge = fn (?string $end) => $this->user->recurringExpenses()->create([
        'category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'description' => 'Parking',
        'amount_cents' => 100, 'interval' => 'monthly', 'start_date' => '2026-12-01', 'end_date' => $end,
    ]);
    [$open, $ending, $ended] = [$charge(null), $charge('2027-06-01'), $charge('2026-12-05')];
    $ends = fn (): array => array_map(fn ($item) => $item->refresh()->end_date?->toDateString(), [$open, $ending, $ended]);

    $this->post(route('vehicles.archive.store', $vehicle));
    expect($ends())->toBe(['2026-12-14', '2026-12-14', '2026-12-05']);

    $this->delete(route('vehicles.archive.destroy', $vehicle));
    expect($ends())->toBe([null, '2027-06-01', '2026-12-05']);
});

test('deleting a vehicle removes its readings and expenses', function () {
    $vehicle = vehicleFor($this->user);
    $category = $this->user->categories()->create(['name' => 'Parts']);
    $vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 15000]);
    $this->user->expenses()->create(['category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'date' => '2026-01-01', 'amount_cents' => 100]);
    $unrelated = $this->user->expenses()->create(['category_id' => $category->id, 'date' => '2026-01-01', 'amount_cents' => 100]);

    $this->delete(route('vehicles.destroy', vehicleFor(User::factory()->create())))->assertNotFound();
    $this->delete(route('vehicles.destroy', $vehicle))->assertRedirect(route('vehicles.index'));

    expect(OdometerReading::query()->count())->toBe(0)
        ->and(Expense::query()->pluck('id')->all())->toBe([$unrelated->id]);
});

test('vehicle details are stored, with money as cents, and can be cleared', function () {
    $details = [
        'make' => 'Suzuki', 'model' => 'DL650', 'year' => 2009, 'tank_litres' => '22,5',
        'purchase_date' => '2026-07-05', 'purchase_price' => '3.750,00', 'estimated_value' => '3.000,00',
    ];
    $this->post(route('vehicles.store'), vehicleInput($details))->assertSessionHasNoErrors();
    $vehicle = $this->user->vehicles()->sole();

    expect($vehicle->only('make', 'model', 'year', 'tank_litres', 'purchase_price_cents'))
        ->toBe(['make' => 'Suzuki', 'model' => 'DL650', 'year' => 2009, 'tank_litres' => '22.50', 'purchase_price_cents' => 375000])
        ->and($vehicle->purchase_date?->toDateString())->toBe('2026-07-05');

    expect($vehicle->estimated_value_cents)->toBe(300000);

    $this->put(route('vehicles.update', $vehicle), vehicleInput(['purchase_price' => '', 'year' => '']))->assertSessionHasNoErrors();
    expect($vehicle->refresh()->purchase_price_cents)->toBeNull()
        ->and($vehicle->year)->toBeNull()
        ->and($vehicle->make)->toBe('Suzuki');
});

test('vehicle details reject bad input', function () {
    $this->post(route('vehicles.store'), vehicleInput([
        'year' => 1200,
        'tank_litres' => '0',
        'purchase_date' => '2026-07-05',
        'purchase_price' => 'lots',
        'estimated_value' => 'some',
    ]))->assertSessionHasErrors(['year', 'tank_litres', 'purchase_price', 'estimated_value']);

    expect(Vehicle::query()->count())->toBe(0);
});

test('the vehicle page carries lifetime stats', function () {
    $vehicle = vehicleFor($this->user);
    $vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 10500]);
    $category = $this->user->categories()->create(['name' => 'Road tax', 'is_fixed' => true]);
    $this->user->expenses()->create(['category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'date' => '2026-01-01', 'amount_cents' => 1000]);

    $this->get(route('vehicles.show', $vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('stats.distance_km', 500)
        ->where('stats.cost_per_km_cents', 2)
        ->where('stats.running_cost_per_km_cents', 0)
        ->where('stats.ownership_cost_cents', null));
});
