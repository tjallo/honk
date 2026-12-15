<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Actions\GenerateRecurringExpenses;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Models\Reminder;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-03-14');
    $this->user = User::factory()->withTwoFactor()->create();
    $this->category = $this->user->categories()->create(['name' => 'Insurance']);
    $this->vehicle = vehicleFor($this->user, 'Insured');
    $this->actingAs($this->user);
});

function recurringInput(int $categoryId, array $overrides = []): array
{
    return [
        'description' => 'Insurance V-Strom',
        'category_id' => $categoryId,
        'vehicle_id' => test()->vehicle->id,
        'amount' => '20,00',
        'interval' => 'monthly',
        'start_date' => '2026-01-31',
        'end_date' => '',
        'paid' => 'in_advance',
        ...$overrides,
    ];
}

function generatedDates(): array
{
    return Expense::query()->orderBy('date')->get()->map(fn (Expense $expense) => $expense->date->toDateString())->all();
}

test('creating a recurring expense books what is already due', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id))->assertSessionHasNoErrors();

    expect(generatedDates())->toBe(['2026-01-31', '2026-02-28'])
        ->and(Expense::query()->first()?->amount_cents)->toBe(2000);

    $this->get(route('recurring.index'))->assertInertia(fn (Assert $page) => $page
        ->component('ledger/recurring')
        ->where('recurring_expenses.0.next_date', '2026-03-31')
        ->where('recurring_expenses.0.has_entries', true));

    $this->get(route('expenses.index'))->assertInertia(fn (Assert $page) => $page->where('expenses.0.is_auto', true));
});

test('creating rejects bad input and someone else\'s data', function () {
    $stranger = User::factory()->create();
    $theirCategory = $stranger->categories()->create(['name' => 'Theirs']);

    $this->post(route('recurring.store'), recurringInput($theirCategory->id, [
        'vehicle_id' => vehicleFor($stranger)->id,
        'interval' => 'weekly',
        'end_date' => '2025-01-01',
    ]))->assertSessionHasErrors(['category_id', 'vehicle_id', 'interval', 'end_date']);

    expect(RecurringExpense::query()->count())->toBe(0);
});

test('the daily run catches up without creating duplicates', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id));
    CarbonImmutable::setTestNow('2026-05-31');

    app(GenerateRecurringExpenses::class)->handle();
    app(GenerateRecurringExpenses::class)->handle();

    expect(generatedDates())->toBe(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31']);
});

test('editing only affects later entries', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id));
    $recurring = RecurringExpense::query()->sole();

    $this->put(route('recurring.update', $recurring), recurringInput($this->category->id, ['amount' => '25']))
        ->assertSessionHasNoErrors();
    CarbonImmutable::setTestNow('2026-03-31');
    app(GenerateRecurringExpenses::class)->handle();

    expect(Expense::query()->orderBy('date')->pluck('amount_cents')->all())->toBe([2000, 2000, 2500]);
});

test('updating cannot move the periods once entries exist', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id));
    $recurring = RecurringExpense::query()->sole();

    $this->put(route('recurring.update', $recurring), recurringInput($this->category->id, [
        'start_date' => '2025-01-01',
        'interval' => 'yearly',
    ]))->assertSessionHasErrors(['start_date', 'interval']);

    expect(Expense::query()->count())->toBe(2);
});

test('deleting keeps the existing entries, and others cannot touch it', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id));
    $recurring = RecurringExpense::query()->sole();

    $stranger = User::factory()->withTwoFactor()->create();
    $this->actingAs($stranger);
    $this->put(route('recurring.update', $recurring), recurringInput($stranger->categories()->create(['name' => 'Own'])->id, ['vehicle_id' => vehicleFor($stranger)->id]))
        ->assertNotFound();
    $this->delete(route('recurring.destroy', $recurring))->assertNotFound();

    $this->actingAs($this->user);
    $this->delete(route('recurring.destroy', $recurring))->assertSessionHasNoErrors();

    expect(RecurringExpense::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(2);
});

test('a category with a recurring expense cannot be deleted', function () {
    $this->post(route('recurring.store'), recurringInput($this->category->id, ['start_date' => '2027-01-01']));

    $this->delete(route('categories.destroy', $this->category))->assertSessionHasErrors('category');
});

test('archiving a vehicle ends its recurring expenses', function () {
    $vehicle = vehicleFor($this->user);
    $input = fn (?string $end) => recurringInput($this->category->id, ['vehicle_id' => $vehicle->id, 'end_date' => $end]);
    $this->post(route('recurring.store'), $input(''));
    $this->post(route('recurring.store'), $input('2027-01-01'));
    $this->post(route('recurring.store'), $input('2026-02-01'));

    $this->post(route('vehicles.archive.store', $vehicle));

    expect(RecurringExpense::query()->orderBy('id')->get()->map(fn (RecurringExpense $r) => $r->end_date?->toDateString())->all())
        ->toBe(['2026-03-14', '2026-03-14', '2026-02-01']);
});

test('deleting a vehicle or account removes its recurring expenses', function () {
    $vehicle = vehicleFor($this->user);
    $this->post(route('recurring.store'), recurringInput($this->category->id, ['vehicle_id' => $vehicle->id]));
    $this->delete(route('vehicles.destroy', $vehicle));

    expect(RecurringExpense::query()->count())->toBe(0)
        ->and(Expense::query()->count())->toBe(0);

    $this->post(route('recurring.store'), recurringInput($this->category->id));
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(RecurringExpense::query()->count())->toBe(0);
});

function coverDates(): array
{
    return Expense::query()->orderBy('date')->get()
        ->map(fn (Expense $expense) => [$expense->covers_from?->toDateString(), $expense->covers_to?->toDateString()])->all();
}

test('generated entries get the period they pay for, recalculated when saved', function () {
    $input = recurringInput($this->category->id, ['interval' => 'quarterly', 'start_date' => '2025-10-28']);

    $this->post(route('recurring.store'), [...$input, 'paid' => 'afterwards'])->assertSessionHasNoErrors();
    expect(coverDates())->toBe([['2025-07-28', '2025-10-27'], ['2025-10-28', '2026-01-27']]);

    $recurring = RecurringExpense::query()->sole();
    $this->put(route('recurring.update', $recurring), $input)->assertSessionHasNoErrors();
    expect(coverDates())->toBe([['2025-10-28', '2026-01-27'], ['2026-01-28', '2026-04-27']]);

    $this->put(route('recurring.update', $recurring), [...$input, 'paid' => 'sometimes'])->assertSessionHasErrors('paid');
});

test('a recurring expense keeps its reminders', function () {
    $category = $this->user->categories()->create(['name' => 'Road tax']);
    $input = [
        'description' => 'Road tax', 'category_id' => $category->id, 'vehicle_id' => $this->vehicle->id, 'amount' => '38', 'interval' => 'quarterly',
        'start_date' => '2030-01-01', 'paid' => 'afterwards', 'reminders' => [['amount' => 1, 'unit' => 'weeks']],
    ];

    $this->post(route('recurring.store'), $input)->assertSessionHasNoErrors();
    $recurring = RecurringExpense::query()->where('description', 'Road tax')->sole();
    expect($recurring->reminders()->count())->toBe(1);

    $this->delete(route('recurring.destroy', $recurring));
    expect(Reminder::query()->count())->toBe(0);
});
