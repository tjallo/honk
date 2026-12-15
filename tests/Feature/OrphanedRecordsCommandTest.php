<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Expense;

function orphanFor(User $user): Expense
{
    $category = $user->categories()->create(['name' => 'Parts '.$user->id]);

    return $user->expenses()->create(['category_id' => $category->id, 'date' => '2026-03-14', 'amount_cents' => 1000]);
}

test('honk:orphans lists users with records that have no vehicle', function () {
    $user = User::factory()->create(['email' => 'me@example.com']);
    orphanFor($user);

    $this->artisan('honk:orphans')->expectsOutputToContain('me@example.com')->assertSuccessful();
});

test('honk:orphans assigns only the owner\'s orphans to the vehicle', function () {
    $mine = User::factory()->create();
    $other = User::factory()->create();
    $vehicle = vehicleFor($mine);
    $own = orphanFor($mine);
    $theirs = orphanFor($other);

    $this->artisan('honk:orphans', ['--vehicle' => $vehicle->id])
        ->expectsConfirmation('Assign 1 records to V-Strom ('.$mine->email.')?', 'yes')
        ->assertSuccessful();

    expect($own->refresh()->vehicle_id)->toBe($vehicle->id)
        ->and($theirs->refresh()->vehicle_id)->toBeNull();
});
