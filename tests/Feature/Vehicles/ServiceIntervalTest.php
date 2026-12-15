<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\ServiceInterval;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-14');
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
    $this->vehicle = vehicleFor($this->user);
});

test('intervals can be added, changed and deleted', function () {
    $this->post(route('vehicles.service-intervals.store', $this->vehicle), ['name' => 'Engine oil', 'every_km' => 6000, 'every_months' => 12])
        ->assertSessionHasNoErrors();
    $interval = ServiceInterval::query()->sole();

    $this->put(route('service-intervals.update', $interval), ['name' => 'Oil', 'every_months' => 6])->assertSessionHasNoErrors();
    expect($interval->refresh())->name->toBe('Oil')->every_months->toBe(6);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('service_intervals.0.status', 'never'));

    $this->delete(route('service-intervals.destroy', $interval))->assertSessionHasNoErrors();
    expect(ServiceInterval::query()->count())->toBe(0);
});

test('a distance or a time is required', function () {
    $this->post(route('vehicles.service-intervals.store', $this->vehicle), ['name' => 'Engine oil'])
        ->assertSessionHasErrors(['every_km', 'every_months']);

    expect(ServiceInterval::query()->count())->toBe(0);
});

test('someone else\'s vehicle and intervals are not found', function () {
    $theirs = vehicleFor(User::factory()->create());
    $interval = $theirs->serviceIntervals()->create(['name' => 'Oil', 'every_km' => 1000]);

    $this->post(route('vehicles.service-intervals.store', $theirs), ['name' => 'Oil', 'every_km' => 1000])->assertNotFound();
    $this->put(route('service-intervals.update', $interval), ['name' => 'Oil', 'every_km' => 1000])->assertNotFound();
    $this->delete(route('service-intervals.destroy', $interval))->assertNotFound();
});

test('deleting an interval keeps its maintenance records', function () {
    $interval = $this->vehicle->serviceIntervals()->create(['name' => 'Oil', 'every_km' => 1000]);
    $record = $this->vehicle->maintenanceRecords()->create(['date' => '2026-01-01', 'odometer_km' => 11000, 'title' => 'Oil']);
    $record->serviceIntervals()->attach($interval);

    $this->delete(route('service-intervals.destroy', $interval));

    expect(MaintenanceRecord::query()->count())->toBe(1);
});

test('home and the vehicle card list only what is due soon or overdue', function () {
    $this->vehicle->odometerReadings()->create(['date' => '2026-12-01', 'odometer_km' => 16500]);
    $record = $this->vehicle->maintenanceRecords()->create(['date' => '2026-08-01', 'odometer_km' => 10000, 'title' => 'Service']);
    foreach (['Overdue' => 6000, 'Soon' => 7000, 'Fine' => 20000] as $name => $km) {
        $record->serviceIntervals()->attach($this->vehicle->serviceIntervals()->create(['name' => $name, 'every_km' => $km]));
    }
    $this->vehicle->serviceIntervals()->create(['name' => 'Never', 'every_km' => 1000]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('due', 2)
        ->where('due.0.title', 'Overdue')
        ->where('due.0.detail', 'overdue by 500 km')
        ->where('due.1.detail', '500 km left')
        ->where('due.1.url', "/vehicles/{$this->vehicle->id}?tab=maintenance")
        ->has('vehicles.0.due', 2));
});

test('intervals come most urgent first, with the never logged last', function () {
    $this->vehicle->odometerReadings()->create(['date' => '2026-12-01', 'odometer_km' => 16500]);
    $record = $this->vehicle->maintenanceRecords()->create(['date' => '2026-12-01', 'odometer_km' => 16000, 'title' => 'Service']);
    foreach (['A never' => null, 'B fine' => 20000, 'C overdue' => 400, 'D soon' => 600] as $name => $everyKm) {
        $interval = $this->vehicle->serviceIntervals()->create(['name' => $name, 'every_km' => $everyKm ?? 1000]);
        if ($everyKm !== null) {
            $record->serviceIntervals()->attach($interval);
        }
    }

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('service_intervals.0.name', 'C overdue')
        ->where('service_intervals.1.name', 'D soon')
        ->where('service_intervals.2.name', 'B fine')
        ->where('service_intervals.3.name', 'A never'));
});
