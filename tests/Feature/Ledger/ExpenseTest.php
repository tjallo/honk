<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->category = $this->user->categories()->create(['name' => 'Parts']);
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

function expenseFor(User $user, int $categoryId, string $date = '2026-03-14'): Expense
{
    return $user->expenses()->create(['category_id' => $categoryId, 'date' => $date, 'amount_cents' => 1000]);
}

test('index filters on category and year and hides other users', function () {
    $other = $this->user->categories()->create(['name' => 'Other']);
    $match = expenseFor($this->user, $this->category->id);
    expenseFor($this->user, $this->category->id, '2025-12-31');
    expenseFor($this->user, $other->id);
    $stranger = User::factory()->create();
    expenseFor($stranger, $stranger->categories()->create(['name' => 'Parts'])->id);

    $this->get(route('expenses.index', ['category_id' => $this->category->id, 'year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('ledger/expenses')
            ->has('expenses', 1)
            ->where('expenses.0.id', $match->id)
            ->where('expenses.0.date', '2026-03-14')
            ->where('years', [2026, 2025]));

    $this->get(route('expenses.index'))->assertInertia(fn (Assert $page) => $page->has('expenses', 3));
});

test('index rejects a non-numeric filter', function () {
    $this->get(route('expenses.index', ['year' => 'soon']))->assertSessionHasErrors('year');
});

test('an expense can be created with a Dutch amount', function () {
    $this->post(route('expenses.store'), [
        'category_id' => $this->category->id,
        'vehicle_id' => $this->vehicle->id,
        'date' => '2026-03-14',
        'amount' => '1.234,56',
        'description' => 'Chain',
    ])->assertSessionHasNoErrors();

    $expense = $this->user->expenses()->sole();

    expect($expense->amount_cents)->toBe(123456)
        ->and($expense->date->toDateString())->toBe('2026-03-14')
        ->and($expense->description)->toBe('Chain');
});

test('creating rejects bad input, someone else\'s category and a missing or foreign vehicle', function () {
    $stranger = User::factory()->create();
    $theirs = $stranger->categories()->create(['name' => 'Theirs']);

    $this->post(route('expenses.store'), [
        'category_id' => $theirs->id,
        'vehicle_id' => vehicleFor($stranger)->id,
        'date' => '14-03-2026',
        'amount' => '1.234',
    ])->assertSessionHasErrors(['category_id', 'vehicle_id', 'date', 'amount']);

    $this->post(route('expenses.store'), ['category_id' => $this->category->id, 'date' => '2026-03-14', 'amount' => '1'])
        ->assertSessionHasErrors('vehicle_id');

    expect(Expense::query()->count())->toBe(0);
});

test('an expense can be updated', function () {
    $expense = expenseFor($this->user, $this->category->id);

    $this->put(route('expenses.update', $expense), [
        'category_id' => $this->category->id,
        'vehicle_id' => $this->vehicle->id,
        'date' => '2026-04-01',
        'amount' => '12.5',
        'description' => '',
    ])->assertSessionHasNoErrors();

    expect($expense->refresh()->amount_cents)->toBe(1250)
        ->and($expense->description)->toBeNull();
});

test('updating rejects a negative amount and other users', function () {
    $mine = expenseFor($this->user, $this->category->id);
    $stranger = User::factory()->create();
    $theirs = expenseFor($stranger, $stranger->categories()->create(['name' => 'Parts'])->id);
    $input = ['category_id' => $this->category->id, 'vehicle_id' => $this->vehicle->id, 'date' => '2026-04-01', 'amount' => '5'];

    $this->put(route('expenses.update', $mine), [...$input, 'amount' => '-5'])->assertSessionHasErrors('amount');
    $this->put(route('expenses.update', $theirs), $input)->assertNotFound();

    expect($mine->refresh()->amount_cents)->toBe(1000)
        ->and($theirs->refresh()->amount_cents)->toBe(1000);
});

test('an expense can be deleted, but not someone else\'s', function () {
    $mine = expenseFor($this->user, $this->category->id);
    $stranger = User::factory()->create();
    $theirs = expenseFor($stranger, $stranger->categories()->create(['name' => 'Parts'])->id);

    $this->delete(route('expenses.destroy', $theirs))->assertNotFound();
    $this->delete(route('expenses.destroy', $mine))->assertSessionHasNoErrors();

    $this->assertModelMissing($mine);
    $this->assertModelExists($theirs);
});

test('deleting your account removes your ledger', function () {
    expenseFor($this->user, $this->category->id);

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(Expense::query()->count())->toBe(0);
});

test('an expense can cover a period, which needs both ends in order', function () {
    $input = ['category_id' => $this->category->id, 'vehicle_id' => $this->vehicle->id, 'date' => '2026-11-02', 'amount' => '200,48'];

    $this->post(route('expenses.store'), [...$input, 'covers_from' => '2026-11-02', 'covers_to' => '2027-11-01'])
        ->assertSessionHasNoErrors();
    expect(Expense::query()->sole()->covers_to?->toDateString())->toBe('2027-11-01');

    $this->post(route('expenses.store'), [...$input, 'covers_from' => '2026-11-02', 'covers_to' => '2026-11-01'])
        ->assertSessionHasErrors('covers_to');
    $this->post(route('expenses.store'), [...$input, 'covers_from' => '2026-11-02', 'covers_to' => ''])
        ->assertSessionHasErrors('covers_to');
    $this->post(route('expenses.store'), [...$input, 'covers_to' => '2026-11-02'])
        ->assertSessionHasErrors('covers_from');
});
