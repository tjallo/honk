<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicles\Jobs\DeleteStoredObjects;
use App\Modules\Vehicles\Models\Attachment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-14');
    Queue::fake();
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
    $this->vehicle = vehicleFor($this->user);
});

function fileOn(Document $document): Attachment
{
    return Attachment::query()->create([
        'user_id' => $document->user_id, 'attachable_type' => 'document', 'attachable_id' => $document->id,
        'object_key' => 'attachments/'.Str::uuid(), 'original_name' => 'policy.pdf', 'mime_type' => 'application/pdf',
        'kind' => 'pdf', 'size_bytes' => 10, 'status' => 'ready',
    ]);
}

test('documents can be added, listed soonest first, changed and deleted with their files', function () {
    $this->post(route('documents.store'), ['title' => 'Passport', 'vehicle_id' => $this->vehicle->id, 'expires_on' => ''])->assertSessionHasNoErrors();
    $this->post(route('documents.store'), ['title' => 'Insurance', 'vehicle_id' => $this->vehicle->id, 'expires_on' => '2026-12-20'])->assertSessionHasNoErrors();
    $insurance = Document::query()->where('title', 'Insurance')->sole();
    fileOn($insurance);

    $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page
        ->component('documents/index')
        ->where('documents.0.title', 'Insurance')
        ->where('documents.0.status', 'expiring')
        ->where('documents.0.days_left', 6)
        ->has('documents.0.attachments', 1)
        ->where('documents.1.status', 'none'));

    $this->put(route('documents.update', $insurance), ['title' => 'Policy', 'vehicle_id' => $this->vehicle->id, 'expires_on' => '2026-12-01'])->assertSessionHasNoErrors();
    expect($insurance->refresh())->title->toBe('Policy')->vehicle_id->toBe($this->vehicle->id);

    $this->delete(route('documents.destroy', $insurance))->assertSessionHasNoErrors();
    expect(Document::query()->count())->toBe(1)
        ->and(Attachment::query()->count())->toBe(0);
    Queue::assertPushed(DeleteStoredObjects::class);
});

test('bad input and someone else\'s records are rejected', function () {
    $other = User::factory()->create();
    $theirs = $other->documents()->create(['title' => 'Theirs']);

    $this->post(route('documents.store'), ['title' => '', 'vehicle_id' => vehicleFor($other)->id, 'expires_on' => 'soon'])
        ->assertSessionHasErrors(['title', 'vehicle_id', 'expires_on']);
    $this->put(route('documents.update', $theirs), ['title' => 'Mine', 'vehicle_id' => $this->vehicle->id])->assertNotFound();
    $this->delete(route('documents.destroy', $theirs))->assertNotFound();
    $this->post(route('documents.store'), ['title' => 'No vehicle'])->assertSessionHasErrors('vehicle_id');
});

test('deleting a vehicle deletes its documents and their files', function () {
    fileOn($this->user->documents()->create(['title' => 'Insurance', 'vehicle_id' => $this->vehicle->id]));

    $this->delete(route('vehicles.destroy', $this->vehicle));

    expect(Document::query()->count())->toBe(0)
        ->and(Attachment::query()->count())->toBe(0);
});

test('expired and expiring documents are due', function () {
    $this->user->documents()->create(['title' => 'Insurance', 'vehicle_id' => $this->vehicle->id, 'expires_on' => '2027-01-13']);
    $this->user->documents()->create(['title' => 'Licence', 'expires_on' => '2026-12-11']);
    $this->user->documents()->create(['title' => 'Later', 'expires_on' => '2027-01-14']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('due', 2)
        ->where('due.0.title', 'Licence')
        ->where('due.0.detail', 'expired 3 days ago')
        ->where('due.1.detail', 'expires in 30 days')
        ->where('due.1.url', '/documents')
        ->has('vehicles.0.due', 1));
});
