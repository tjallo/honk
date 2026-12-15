<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\OdometerReading;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->fuel = $this->user->categories()->create(['name' => 'Fuel', 'is_system' => true]);
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

function fillUpInput(array $overrides = []): array
{
    return [
        'date' => '2026-03-14',
        'odometer_km' => 10300,
        'litres' => '12,5',
        'amount' => '25,00',
        'missed_previous' => '0',
        ...$overrides,
    ];
}

test('logging a fill-up creates the entry, expense and reading', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput())
        ->assertRedirect(route('vehicles.show', $this->vehicle));

    $entry = FuelEntry::query()->sole();

    expect($entry->litres)->toBe('12.500')
        ->and($entry->expense->only('amount_cents', 'category_id', 'vehicle_id', 'description'))
        ->toBe(['amount_cents' => 2500, 'category_id' => $this->fuel->id, 'vehicle_id' => $this->vehicle->id, 'description' => '12,5 l'])
        ->and($this->vehicle->odometerReadings()->sole()->only('odometer_km', 'source_type', 'source_id'))
        ->toBe(['odometer_km' => 10300, 'source_type' => 'fuel_entry', 'source_id' => $entry->id]);
});

test('logging rejects bad input and other users', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput([
        'litres' => '0',
        'amount' => 'free',
        'odometer_km' => '-1',
    ]))->assertSessionHasErrors(['litres', 'amount', 'odometer_km']);

    $this->post(route('vehicles.fuel-entries.store', vehicleFor(User::factory()->create())), fillUpInput())
        ->assertNotFound();

    expect(FuelEntry::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(0);
});

test('updating a fill-up updates its expense and reading', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput());
    $entry = FuelEntry::query()->sole();

    $this->put(route('fuel-entries.update', $entry), fillUpInput(['odometer_km' => 10400, 'amount' => '30']))
        ->assertSessionHasNoErrors();

    expect(Expense::query()->sole()->amount_cents)->toBe(3000)
        ->and(OdometerReading::query()->sole()->odometer_km)->toBe(10400);

    $this->put(route('fuel-entries.update', $entry), fillUpInput(['litres' => '-1']))->assertSessionHasErrors('litres');
});

test('deleting a fill-up removes its expense and reading', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput());

    $this->delete(route('fuel-entries.destroy', FuelEntry::query()->sole()))->assertSessionHasNoErrors();

    expect(FuelEntry::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(0)
        ->and(OdometerReading::query()->count())->toBe(0);
});

test('someone else cannot change a fill-up', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput());
    $entry = FuelEntry::query()->sole();
    $this->actingAs(User::factory()->withTwoFactor()->create());

    $this->put(route('fuel-entries.update', $entry), fillUpInput())->assertNotFound();
    $this->delete(route('fuel-entries.destroy', $entry))->assertNotFound();
});

test('the expense of a fill-up cannot be changed on its own', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput());
    $expense = Expense::query()->sole();

    $this->put(route('expenses.update', $expense), ['category_id' => $this->fuel->id, 'vehicle_id' => $this->vehicle->id, 'date' => '2026-03-14', 'amount' => '1'])
        ->assertForbidden();
    $this->delete(route('expenses.destroy', $expense))->assertForbidden();
});

test('the vehicle page shows consumption', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput(['odometer_km' => 10000]));
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput(['odometer_km' => 10250, 'litres' => '10']));

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('fuel_entries.0.consumption.litres_per_100km', 4)
        ->where('fuel_entries.0.consumption.km_per_litre', 25)
        ->where('fuel_entries.1.consumption', null));
});

test('the fill-up page defaults to the last used vehicle', function () {
    $second = vehicleFor($this->user, 'Car');
    $this->post(route('vehicles.fuel-entries.store', $second), fillUpInput());

    $this->get(route('fill-up'))->assertInertia(fn (Assert $page) => $page
        ->component('vehicles/fill-up')
        ->has('vehicles', 2)
        ->where('vehicle_id', $second->id));
});

test('the fill-up page ignores someone else\'s vehicle', function () {
    $theirs = vehicleFor(User::factory()->create());

    $this->get(route('fill-up', ['vehicle_id' => $theirs->id]))
        ->assertInertia(fn (Assert $page) => $page->where('vehicle_id', $this->vehicle->id));
});

test('deleting a vehicle or account with fill-ups works', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput());
    $this->delete(route('vehicles.destroy', $this->vehicle))->assertRedirect(route('vehicles.index'));
    expect(FuelEntry::query()->count())->toBe(0);

    $this->post(route('vehicles.fuel-entries.store', vehicleFor($this->user)), fillUpInput());
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();
    expect(FuelEntry::query()->count())->toBe(0);
});

test('multiline fill-up notes are stored as given, up to 5000 characters', function () {
    $notes = "Premium fuel\n\n  - shell\n  - E5";

    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput(['notes' => $notes]))
        ->assertSessionHasNoErrors();
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), fillUpInput(['notes' => str_repeat('a', 5001)]))
        ->assertSessionHasErrors('notes');

    expect(FuelEntry::query()->sole()->notes)->toBe($notes);
});
