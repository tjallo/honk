<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\OdometerReading;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->category = $this->user->categories()->create(['name' => 'Maintenance', 'is_system' => true]);
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

function maintenanceInput(array $overrides = []): array
{
    return [
        'date' => '2026-03-14',
        'odometer_km' => 12000,
        'title' => 'Oil change',
        'amount' => '89,95',
        ...$overrides,
    ];
}

test('logging maintenance creates the record, expense and reading', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput())
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->sole();

    expect($record->expense->only('amount_cents', 'category_id', 'description'))
        ->toBe(['amount_cents' => 8995, 'category_id' => $this->category->id, 'description' => 'Oil change'])
        ->and($this->vehicle->odometerReadings()->sole()->only('odometer_km', 'source_type', 'source_id'))
        ->toBe(['odometer_km' => 12000, 'source_type' => 'maintenance_record', 'source_id' => $record->id]);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('maintenance_records.0.title', 'Oil change')
        ->where('expenses.0.source', 'maintenance'));
});

test('logging rejects bad input and other users', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['title' => '', 'amount' => 'x']))
        ->assertSessionHasErrors(['title', 'amount']);
    $this->post(route('vehicles.maintenance-records.store', vehicleFor(User::factory()->create())), maintenanceInput())
        ->assertNotFound();

    expect(MaintenanceRecord::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(0);
});

test('updating maintenance updates its expense and reading', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput());
    $record = MaintenanceRecord::query()->sole();

    $this->put(route('maintenance-records.update', $record), maintenanceInput(['title' => 'Chain', 'odometer_km' => 12500]))
        ->assertSessionHasNoErrors();

    expect(Expense::query()->sole()->description)->toBe('Chain')
        ->and(OdometerReading::query()->sole()->odometer_km)->toBe(12500);

    $this->put(route('maintenance-records.update', $record), maintenanceInput(['date' => 'x']))->assertSessionHasErrors('date');
});

test('deleting maintenance removes its expense and reading', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput());

    $this->delete(route('maintenance-records.destroy', MaintenanceRecord::query()->sole()));

    expect(MaintenanceRecord::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(0)
        ->and(OdometerReading::query()->count())->toBe(0);
});

test('someone else cannot change maintenance, and its expense is managed', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput());
    $record = MaintenanceRecord::query()->sole();

    $this->delete(route('expenses.destroy', $record->expense))->assertForbidden();

    $this->actingAs(User::factory()->withTwoFactor()->create());
    $this->put(route('maintenance-records.update', $record), maintenanceInput())->assertNotFound();
    $this->delete(route('maintenance-records.destroy', $record))->assertNotFound();
});

test('multiline maintenance notes are stored as given, up to 5000 characters', function () {
    $notes = "Oil: 10W-40\n\n  - filter\n  - gasket";

    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['notes' => $notes]))
        ->assertSessionHasNoErrors();
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['notes' => str_repeat('a', 5001)]))
        ->assertSessionHasErrors('notes');

    expect(MaintenanceRecord::query()->sole()->notes)->toBe($notes);
});

test('without a cost there is no expense, and removing the cost removes it', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['amount' => '']))
        ->assertSessionHasNoErrors();
    $record = MaintenanceRecord::query()->sole();
    expect(Expense::query()->count())->toBe(0);

    $this->put(route('maintenance-records.update', $record), maintenanceInput(['amount' => '10']));
    expect(Expense::query()->sole()->amount_cents)->toBe(1000);

    $this->put(route('maintenance-records.update', $record), maintenanceInput(['amount' => '']));
    expect(Expense::query()->count())->toBe(0)
        ->and($record->refresh()->expense_id)->toBeNull();

    $this->delete(route('maintenance-records.destroy', $record))->assertSessionHasNoErrors();
    expect(MaintenanceRecord::query()->count())->toBe(0);
});

test('work by a previous owner needs no date and leaves odometer and costs alone', function () {
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput([
        'by_previous_owner' => '1', 'date' => '', 'odometer_km' => 8000,
    ]))->assertSessionHasNoErrors();

    expect(MaintenanceRecord::query()->sole())->date->toBeNull()->by_previous_owner->toBeTrue()
        ->and(Expense::query()->count())->toBe(0)
        ->and(OdometerReading::query()->count())->toBe(0);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('maintenance_records.0.date', null)
        ->where('stats.distance_km', 0)
        ->has('readings', 0));
});

test('ticked intervals name the record when there is no title', function () {
    $filter = $this->vehicle->serviceIntervals()->create(['name' => 'Oil filter', 'every_km' => 18000]);
    $oil = $this->vehicle->serviceIntervals()->create(['name' => 'Engine oil', 'every_km' => 6000]);

    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['title' => '', 'service_interval_ids' => [$filter->id, $oil->id]]))
        ->assertSessionHasNoErrors();

    expect(MaintenanceRecord::query()->sole()->title)->toBe('Engine oil + Oil filter');

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('maintenance_records.0.service_interval_names', ['Engine oil', 'Oil filter'])
        ->where('service_intervals.0.next_due_km', 18000));
});

test('an interval of another vehicle is rejected, as is a record with neither title nor interval', function () {
    $other = vehicleFor($this->user, 'Car')->serviceIntervals()->create(['name' => 'Tyres', 'every_km' => 1000]);

    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['service_interval_ids' => [$other->id]]))
        ->assertSessionHasErrors('service_interval_ids.0');
    $this->post(route('vehicles.maintenance-records.store', $this->vehicle), maintenanceInput(['title' => '']))
        ->assertSessionHasErrors('title');

    expect(MaintenanceRecord::query()->count())->toBe(0);
});
