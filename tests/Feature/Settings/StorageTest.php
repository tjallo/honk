<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Models\Attachment;
use Inertia\Testing\AssertableInertia as Assert;

function storedFile(User $user, int $vehicleId, int $bytes, string $name, string $status = 'ready'): Attachment
{
    return Attachment::query()->create([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicleId,
        'object_key' => 'attachments/'.$name, 'original_name' => $name, 'mime_type' => 'image/jpeg',
        'kind' => 'image', 'size_bytes' => $bytes, 'status' => $status,
    ]);
}

test('the storage page shows the user\'s own usage and largest files', function () {
    $user = User::factory()->withTwoFactor()->create();
    $vehicle = vehicleFor($user);
    storedFile($user, $vehicle->id, 300, 'big.jpg');
    storedFile($user, $vehicle->id, 100, 'small.jpg');
    storedFile($user, $vehicle->id, 50, 'half.jpg', 'pending');
    storedFile(User::factory()->create(), vehicleFor(User::factory()->create())->id, 9999, 'theirs.jpg');

    $this->actingAs($user)->get(route('storage.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/Storage')
        ->where('used_bytes', 450)
        ->where('quota_bytes', config('honk.limits.storage_bytes'))
        ->where('kinds.0.count', 2)
        ->where('kinds.0.bytes', 400)
        ->where('largest.0.name', 'big.jpg')
        ->has('largest', 2));
});

test('the storage page needs a login', function () {
    $this->get(route('storage.edit'))->assertRedirect(route('login'));
});
