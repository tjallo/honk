<?php

declare(strict_types=1);

use App\Models\User;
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
