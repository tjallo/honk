<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Enums\FuelType;
use App\Modules\Vehicles\Models\FuelGrade;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
});

test('fuel grades can be added, renamed and deleted', function () {
    $this->post(route('fuel-grades.store'), ['name' => 'Euro 95 E10'])->assertSessionHasNoErrors();
    $grade = FuelGrade::query()->sole();

    $this->put(route('fuel-grades.update', $grade), ['name' => 'Euro 95 E5'])->assertSessionHasNoErrors();

    $this->get(route('fuel-grades.index'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/FuelGrades')
        ->where('grades.0.name', 'Euro 95 E5')
        ->where('grades.0.in_use', false));

    $this->delete(route('fuel-grades.destroy', $grade))->assertSessionHasNoErrors();

    expect(FuelGrade::query()->count())->toBe(0);
});

test('a grade belongs to a fuel type or to every fuel', function () {
    $this->post(route('fuel-grades.store'), ['name' => 'E85', 'fuel_type' => 'petrol'])->assertSessionHasNoErrors();
    $this->post(route('fuel-grades.store'), ['name' => 'Anything', 'fuel_type' => ''])->assertSessionHasNoErrors();
    $this->post(route('fuel-grades.store'), ['name' => 'Rocket fuel', 'fuel_type' => 'plutonium'])->assertSessionHasErrors('fuel_type');

    expect(FuelGrade::query()->where('name', 'E85')->sole()->fuel_type)->toBe(FuelType::Petrol)
        ->and(FuelGrade::query()->where('name', 'Anything')->sole()->fuel_type)->toBeNull()
        ->and(FuelGrade::query()->count())->toBe(2);

    $grade = FuelGrade::query()->where('name', 'E85')->sole();
    $this->put(route('fuel-grades.update', $grade), ['name' => 'E85', 'fuel_type' => 'diesel']);
    expect($grade->refresh()->fuel_type)->toBe(FuelType::Diesel);

    // Where NULL sorts differs per database, so look the grades up by name.
    $this->get(route('fuel-grades.index'))->assertInertia(fn (Assert $page) => $page
        ->where('grades', fn ($grades) => collect($grades)->pluck('fuel_type', 'name')->all() === ['Anything' => null, 'E85' => 'diesel']
            || collect($grades)->pluck('fuel_type', 'name')->all() === ['E85' => 'diesel', 'Anything' => null]));
});

test('the defaults have unique names and only use fuel types that exist', function () {
    $names = array_column(FuelGrade::defaults(), 'name');

    expect($names)->toBe(array_values(array_unique($names)))
        ->and(array_unique(array_column(FuelGrade::defaults(), 'fuel_type')))->each->toBeIn(array_column(FuelType::cases(), 'value'));
});

test('a name is required and unique per user', function () {
    User::factory()->create()->fuelGrades()->create(['name' => 'Super 98']);
    $this->post(route('fuel-grades.store'), ['name' => 'Super 98'])->assertSessionHasNoErrors();

    $this->post(route('fuel-grades.store'), ['name' => 'Super 98'])->assertSessionHasErrors('name');
    $this->post(route('fuel-grades.store'), ['name' => ''])->assertSessionHasErrors('name');

    expect($this->user->fuelGrades()->count())->toBe(1);
});

test('someone else\'s grade is not found', function () {
    $theirs = User::factory()->create()->fuelGrades()->create(['name' => 'Theirs']);

    $this->put(route('fuel-grades.update', $theirs), ['name' => 'Mine'])->assertNotFound();
    $this->delete(route('fuel-grades.destroy', $theirs))->assertNotFound();
});

test('a grade in use cannot be deleted, and the account still can', function () {
    $grade = $this->user->fuelGrades()->create(['name' => 'Euro 95 E10']);
    vehicleFor($this->user)->fuelEntries()->create(['date' => '2026-03-14', 'fuel_grade_id' => $grade->id]);

    $this->delete(route('fuel-grades.destroy', $grade))->assertSessionHasErrors('name');
    $this->assertModelExists($grade);
    $this->get(route('fuel-grades.index'))->assertInertia(fn (Assert $page) => $page->where('grades.0.in_use', true));

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();
    expect(FuelGrade::query()->count())->toBe(0);
});
