<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Data\VehicleStatsData;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\OdometerReading;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-03-14');
    $this->user = User::factory()->withTwoFactor()->create();
    $this->fuel = $this->user->categories()->create(['name' => 'Fuel', 'is_system' => true]);
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

test('a date is enough for a draft, which books nothing', function () {
    $this->post(route('vehicles.fuel-entries.store', $this->vehicle), ['date' => '2026-03-14', 'amount' => '20'])
        ->assertSessionHasNoErrors();

    expect(FuelEntry::query()->sole())
        ->isDraft()->toBeTrue()
        ->pending_amount_cents->toBe(2000)
        ->is_full->toBeTrue()
        ->and(Expense::query()->count())->toBe(0)
        ->and(OdometerReading::query()->count())->toBe(0);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->where('fuel_entries.0.is_draft', true)
        ->where('fuel_entries.0.amount_cents', 2000)
        ->where('fuel_entries.0.litres', null));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('drafts.0.vehicle_name', 'V-Strom')
        ->where('drafts.0.date', '2026-03-14')
        ->where('drafts.0.photo_count', 0));
});

test('completing a draft books its expense and reading, and it stays complete', function () {
    $entry = $this->vehicle->fuelEntries()->create(['date' => '2026-03-14']);
    $input = ['date' => '2026-03-14', 'odometer_km' => 10300, 'litres' => '12,5', 'amount' => '25'];

    $this->put(route('fuel-entries.update', $entry), $input)->assertSessionHasNoErrors();

    expect(Expense::query()->sole()->only('amount_cents', 'category_id'))
        ->toBe(['amount_cents' => 2500, 'category_id' => $this->fuel->id])
        ->and(OdometerReading::query()->sole()->odometer_km)->toBe(10300)
        ->and($entry->refresh()->isDraft())->toBeFalse()
        ->and($entry->pending_amount_cents)->toBeNull();

    $this->put(route('fuel-entries.update', $entry), [...$input, 'litres' => ''])->assertSessionHasErrors('litres');
});

test('a draft does not count in the stats', function () {
    $this->vehicle->fuelEntries()->create(['date' => '2026-03-14', 'odometer_km' => 11000, 'litres' => 10, 'pending_amount_cents' => null]);

    expect(VehicleStatsData::fromModel($this->vehicle))
        ->fill_up_count->toBe(0)
        ->total_litres->toBe(0.0)
        ->total_spend_cents->toBe(0);
});

test('a draft can be deleted', function () {
    $entry = $this->vehicle->fuelEntries()->create(['date' => '2026-03-14']);

    $this->delete(route('fuel-entries.destroy', $entry))->assertSessionHasNoErrors();

    expect(FuelEntry::query()->count())->toBe(0);
});

test('grade and station are stored, offered again, and someone else\'s grade is rejected', function () {
    $grade = $this->user->fuelGrades()->create(['name' => 'Euro 95 E10']);
    $theirs = User::factory()->create()->fuelGrades()->create(['name' => 'Theirs']);
    $store = fn (array $input) => $this->post(route('vehicles.fuel-entries.store', $this->vehicle), ['date' => '2026-03-14', ...$input]);

    $store(['fuel_grade_id' => $theirs->id])->assertSessionHasErrors('fuel_grade_id');
    $store(['fuel_grade_id' => $grade->id, 'station' => ' Tango Breda ', 'is_full' => '0'])->assertSessionHasNoErrors();

    expect(FuelEntry::query()->sole())->station->toBe('Tango Breda')->is_full->toBeFalse();

    $this->get(route('fill-up'))->assertInertia(fn (Assert $page) => $page
        ->where('vehicles.0.last_fuel_grade_id', $grade->id)
        ->where('fuel_grades.0.name', 'Euro 95 E10')
        ->where('stations', ['Tango Breda']));
});

test('a photo draft is dated today and takes the last used grade', function () {
    $grade = $this->user->fuelGrades()->create(['name' => 'Super 98']);
    $this->vehicle->fuelEntries()->create(['date' => '2026-03-01', 'fuel_grade_id' => $grade->id]);

    $id = $this->postJson(route('vehicles.fuel-drafts.store', $this->vehicle))->assertCreated()->json('id');

    expect(FuelEntry::query()->findOrFail($id))
        ->date->toDateString()->toBe('2026-03-14')
        ->fuel_grade_id->toBe($grade->id)
        ->is_full->toBeTrue();

    $this->postJson(route('vehicles.fuel-drafts.store', vehicleFor(User::factory()->create())))->assertNotFound();
});
