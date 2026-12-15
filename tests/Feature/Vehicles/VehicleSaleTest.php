<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
    $this->vehicle = vehicleFor($this->user);
    $this->vehicle->update(['purchase_date' => '2026-07-05']);
});

function saleInput(array $overrides = []): array
{
    return ['sold_date' => '2026-12-01', 'sale_price' => '3000', 'odometer_km' => 12000, ...$overrides];
}

test('marking as sold records the sale, archives and adds the final reading', function () {
    $this->post(route('vehicles.sale.store', $this->vehicle), saleInput(['sale_price' => '3000']))->assertSessionHasNoErrors();

    expect($this->vehicle->refresh())
        ->sold_date->toDateString()->toBe('2026-12-01')
        ->sale_price_cents->toBe(300000)
        ->archived_at->not->toBeNull()
        ->and($this->vehicle->odometerReadings()->sole()->only('odometer_km', 'source_type'))
        ->toBe(['odometer_km' => 12000, 'source_type' => 'sale']);

    $reading = $this->vehicle->odometerReadings()->sole();
    $this->delete(route('odometer-readings.destroy', $reading))->assertForbidden();

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('vehicle.sale_odometer_km', 12000));
});

test('editing the sale moves the reading, and undoing clears everything', function () {
    $this->post(route('vehicles.sale.store', $this->vehicle), saleInput(['sale_price' => '']));

    $this->put(route('vehicles.sale.update', $this->vehicle), saleInput(['odometer_km' => 12500, 'sold_date' => '2026-12-02']))
        ->assertSessionHasNoErrors();
    expect($this->vehicle->odometerReadings()->sole()->odometer_km)->toBe(12500);

    $this->delete(route('vehicles.sale.destroy', $this->vehicle))->assertSessionHasNoErrors();

    expect($this->vehicle->refresh())
        ->sold_date->toBeNull()
        ->sale_price_cents->toBeNull()
        ->archived_at->toBeNull()
        ->and($this->vehicle->odometerReadings()->count())->toBe(0);
});

test('a sale stops the recurring charges on the sold date until it is undone', function () {
    $this->travelTo('2026-12-14');
    $category = $this->user->categories()->create(['name' => 'Parking']);
    $charge = $this->user->recurringExpenses()->create([
        'category_id' => $category->id, 'vehicle_id' => $this->vehicle->id, 'description' => 'Parking',
        'amount_cents' => 100, 'interval' => 'monthly', 'start_date' => '2026-12-01',
    ]);

    $this->post(route('vehicles.sale.store', $this->vehicle), saleInput());
    expect($charge->refresh()->end_date?->toDateString())->toBe('2026-12-01');

    $this->put(route('vehicles.sale.update', $this->vehicle), saleInput(['sold_date' => '2026-12-10']));
    expect($charge->refresh()->end_date?->toDateString())->toBe('2026-12-10');

    $this->delete(route('vehicles.archive.destroy', $this->vehicle));
    expect($charge->refresh()->end_date?->toDateString())->toBe('2026-12-10');

    $this->delete(route('vehicles.sale.destroy', $this->vehicle));
    expect($charge->refresh()->end_date)->toBeNull();
});

test('a sale before the purchase or without odometer is rejected', function () {
    $this->post(route('vehicles.sale.store', $this->vehicle), saleInput(['sold_date' => '2026-07-04', 'odometer_km' => '', 'sale_price' => 'x']))
        ->assertSessionHasErrors(['sold_date', 'odometer_km', 'sale_price']);

    expect($this->vehicle->refresh()->sold_date)->toBeNull();
});

test('someone else\'s vehicle cannot be sold', function () {
    $theirs = vehicleFor(User::factory()->create());

    $this->post(route('vehicles.sale.store', $theirs), saleInput())->assertNotFound();
    $this->put(route('vehicles.sale.update', $theirs), saleInput())->assertNotFound();
    $this->delete(route('vehicles.sale.destroy', $theirs))->assertNotFound();
});

test('the edit vehicle form cannot touch the sale', function () {
    $this->put(route('vehicles.update', $this->vehicle), [
        'name' => 'V-Strom', 'type' => 'motorcycle', 'fuel_type' => 'petrol', 'starting_odometer_km' => 10000,
        'sold_date' => '2026-12-01', 'sale_price' => '3000',
    ])->assertSessionHasNoErrors();

    expect($this->vehicle->refresh())->sold_date->toBeNull()->sale_price_cents->toBeNull();
});
