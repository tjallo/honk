<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Models\OdometerReading;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

test('a reading can be added, even a lower one', function () {
    $this->post(route('vehicles.odometer-readings.store', $this->vehicle), [
        'date' => '2026-03-14',
        'odometer_km' => 9000,
    ])->assertSessionHasNoErrors();

    expect($this->vehicle->odometerReadings()->sole()->odometer_km)->toBe(9000);
});

test('adding a reading rejects bad input and other users', function () {
    $this->post(route('vehicles.odometer-readings.store', $this->vehicle), ['date' => 'soon', 'odometer_km' => -5])
        ->assertSessionHasErrors(['date', 'odometer_km']);

    $this->post(route('vehicles.odometer-readings.store', vehicleFor(User::factory()->create())), [
        'date' => '2026-03-14',
        'odometer_km' => 9000,
    ])->assertNotFound();

    expect(OdometerReading::query()->count())->toBe(0);
});

test('a manual reading can be updated and deleted', function () {
    $reading = $this->vehicle->odometerReadings()->create(['date' => '2026-03-14', 'odometer_km' => 11000]);

    $this->put(route('odometer-readings.update', $reading), ['date' => '2026-03-15', 'odometer_km' => 11500])
        ->assertSessionHasNoErrors();
    expect($reading->refresh()->odometer_km)->toBe(11500);

    $this->put(route('odometer-readings.update', $reading), ['date' => '2026-03-15', 'odometer_km' => 'x'])
        ->assertSessionHasErrors('odometer_km');

    $this->delete(route('odometer-readings.destroy', $reading))->assertSessionHasNoErrors();
    $this->assertModelMissing($reading);
});

test('readings from another source or user cannot be changed', function () {
    $linked = $this->vehicle->odometerReadings()->create([
        'date' => '2026-03-14', 'odometer_km' => 11000, 'source_type' => 'fuel_entry', 'source_id' => 1,
    ]);
    $theirs = vehicleFor(User::factory()->create())->odometerReadings()->create(['date' => '2026-03-14', 'odometer_km' => 1]);
    $input = ['date' => '2026-03-15', 'odometer_km' => 2];

    $this->put(route('odometer-readings.update', $linked), $input)->assertForbidden();
    $this->delete(route('odometer-readings.destroy', $linked))->assertForbidden();
    $this->put(route('odometer-readings.update', $theirs), $input)->assertNotFound();
    $this->delete(route('odometer-readings.destroy', $theirs))->assertNotFound();

    expect(OdometerReading::query()->count())->toBe(2);
});

test('multiline reading notes are stored as given, up to 5000 characters', function () {
    $notes = "Read at home\n  before the trip";
    $input = ['date' => '2026-03-14', 'odometer_km' => 11000];

    $this->post(route('vehicles.odometer-readings.store', $this->vehicle), [...$input, 'notes' => $notes])
        ->assertSessionHasNoErrors();
    $this->post(route('vehicles.odometer-readings.store', $this->vehicle), [...$input, 'notes' => str_repeat('a', 5001)])
        ->assertSessionHasErrors('notes');

    expect($this->vehicle->odometerReadings()->sole()->notes)->toBe($notes);
});
