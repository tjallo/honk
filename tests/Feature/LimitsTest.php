<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
});

test('the number of vehicles is limited, archived ones included', function () {
    config()->set('honk.limits.vehicles', 2);
    $vehicle = ['name' => 'Third', 'type' => 'car', 'fuel_type' => 'petrol', 'starting_odometer_km' => 1];
    vehicleFor($this->user, 'First');
    vehicleFor($this->user, 'Second')->forceFill(['archived_at' => now()])->save();

    $this->post(route('vehicles.store'), $vehicle)->assertSessionHasErrors('name');
    expect($this->user->vehicles()->count())->toBe(2);

    config()->set('honk.limits.vehicles', 3);
    $this->post(route('vehicles.store'), $vehicle)->assertSessionHasNoErrors();
    expect($this->user->vehicles()->count())->toBe(3);
});

test('the number of documents is limited', function () {
    config()->set('honk.limits.documents', 1);
    $vehicle = vehicleFor($this->user);

    $this->post(route('documents.store'), ['title' => 'One', 'vehicle_id' => $vehicle->id])->assertSessionHasNoErrors();
    $this->post(route('documents.store'), ['title' => 'Two', 'vehicle_id' => $vehicle->id])->assertSessionHasErrors('title');

    expect($this->user->documents()->count())->toBe(1);
});

test('another user\'s records do not count against the limits', function () {
    config()->set('honk.limits.vehicles', 1);
    vehicleFor(User::factory()->create());

    $this->post(route('vehicles.store'), ['name' => 'Mine', 'type' => 'car', 'fuel_type' => 'petrol', 'starting_odometer_km' => 1])
        ->assertSessionHasNoErrors();
});
