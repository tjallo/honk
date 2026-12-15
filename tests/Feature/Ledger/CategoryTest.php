<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Category;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
});

test('index lists only your own categories', function () {
    $this->user->categories()->create(['name' => 'Mine']);
    User::factory()->create()->categories()->create(['name' => 'Theirs']);

    $this->get(route('categories.index'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/Categories')
        ->has('categories', 1)
        ->where('categories.0.name', 'Mine'));
});

test('a category can be created', function () {
    $this->post(route('categories.store'), ['name' => 'Tyres'])
        ->assertSessionHasNoErrors();

    expect($this->user->categories()->sole()->only('name', 'is_system'))
        ->toBe(['name' => 'Tyres', 'is_system' => false]);
});

test('creating rejects a duplicate name', function () {
    $this->user->categories()->create(['name' => 'Tyres']);

    $this->post(route('categories.store'), ['name' => 'Tyres'])
        ->assertSessionHasErrors(['name']);

    expect(Category::query()->count())->toBe(1);
});

test('a category can be updated', function () {
    $category = $this->user->categories()->create(['name' => 'Tyres']);

    $this->put(route('categories.update', $category), ['name' => 'Tires'])
        ->assertSessionHasNoErrors();

    expect($category->refresh()->name)->toBe('Tires');
});

test('updating rejects an empty name, system categories and other users', function () {
    $mine = $this->user->categories()->create(['name' => 'Tyres']);
    $system = $this->user->categories()->create(['name' => 'Fuel', 'is_system' => true]);
    $theirs = User::factory()->create()->categories()->create(['name' => 'Theirs']);

    $this->put(route('categories.update', $mine), ['name' => ''])->assertSessionHasErrors('name');
    $this->put(route('categories.update', $system), ['name' => 'Petrol'])->assertForbidden();
    $this->put(route('categories.update', $theirs), ['name' => 'Hijacked'])->assertNotFound();

    expect($system->refresh()->name)->toBe('Fuel')
        ->and($theirs->refresh()->name)->toBe('Theirs');
});

test('a category can be deleted', function () {
    $category = $this->user->categories()->create(['name' => 'Tyres']);

    $this->delete(route('categories.destroy', $category))->assertSessionHasNoErrors();

    $this->assertModelMissing($category);
});

test('deleting rejects system categories, used categories and other users', function () {
    $system = $this->user->categories()->create(['name' => 'Fuel', 'is_system' => true]);
    $used = $this->user->categories()->create(['name' => 'Parts']);
    $this->user->expenses()->create(['category_id' => $used->id, 'date' => '2026-03-14', 'amount_cents' => 100]);
    $theirs = User::factory()->create()->categories()->create(['name' => 'Theirs']);

    $this->delete(route('categories.destroy', $system))->assertForbidden();
    $this->delete(route('categories.destroy', $used))->assertSessionHasErrors('category');
    $this->delete(route('categories.destroy', $theirs))->assertNotFound();

    expect(Category::query()->count())->toBe(3);
});

test('a category can be marked as a fixed cost', function () {
    $this->post(route('categories.store'), ['name' => 'Parking', 'is_fixed' => '1'])->assertSessionHasNoErrors();
    $this->post(route('categories.store'), ['name' => 'Tyres', 'is_fixed' => 'maybe'])->assertSessionHasErrors('is_fixed');

    expect($this->user->categories()->sole()->is_fixed)->toBeTrue();
});

test('a built-in category is translated until it is renamed', function () {
    $this->user->forceFill(['locale' => 'nl'])->save();
    $category = $this->user->categories()->create(['name' => 'Parts', 'translation_key' => 'parts']);

    $this->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page->where('categories.0.name', 'Onderdelen'));

    $this->put(route('categories.update', $category), ['name' => 'Onderdelen'])->assertSessionHasNoErrors();

    expect($category->refresh()->only('name', 'translation_key'))->toBe(['name' => 'Parts', 'translation_key' => 'parts']);

    $this->put(route('categories.update', $category), ['name' => 'Spullen'])->assertSessionHasNoErrors();

    expect($category->refresh()->only('name', 'translation_key'))->toBe(['name' => 'Spullen', 'translation_key' => null]);
});

test('your own category is never translated', function () {
    $this->user->forceFill(['locale' => 'nl'])->save();

    $this->post(route('categories.store'), ['name' => 'Parts', 'translation_key' => 'road_tax']);

    $this->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page->where('categories.0.name', 'Parts'));

    expect($this->user->categories()->sole()->translation_key)->toBeNull();
});
