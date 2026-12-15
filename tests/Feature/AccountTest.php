<?php

declare(strict_types=1);

use App\Actions\DeleteAccount;
use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Jobs\DeleteStoredObjects;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function seedAccount(User $user, string $marker): void
{
    $vehicle = vehicleFor($user, $marker);
    $document = (new Document)->forceFill(['user_id' => $user->id, 'vehicle_id' => $vehicle->id, 'title' => $marker, 'expires_on' => '2027-01-01']);
    $document->save();
    $document->reminders()->create(['amount' => 1, 'unit' => 'weeks']);
    DB::table('attachments')->insert([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicle->id, 'object_key' => 'k-'.$marker,
        'original_name' => 'f.jpg', 'mime_type' => 'image/jpeg', 'kind' => 'image', 'size_bytes' => 10, 'status' => 'ready',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'x', 'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
}

test('deleting an account leaves no row behind and queues the files', function () {
    Queue::fake();
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    seedAccount($alice, 'ALICE');
    seedAccount($bob, 'BOB');

    app(DeleteAccount::class)->handle($alice);

    foreach (Schema::getTableListing(schemaQualified: false) as $table) {
        if (Schema::hasColumn($table, 'user_id')) {
            expect(DB::table($table)->where('user_id', $alice->id)->count())->toBe(0, $table);
        }
    }

    expect(User::query()->whereKey($alice->id)->exists())->toBeFalse()
        ->and(DB::table('notifications')->where('notifiable_id', $alice->id)->count())->toBe(0)
        ->and(Reminder::query()->count())->toBe(1)
        ->and(DB::table('vehicles')->where('user_id', $bob->id)->count())->toBe(1)
        ->and(DB::table('attachments')->where('user_id', $bob->id)->count())->toBe(1)
        ->and(DB::table('notifications')->where('notifiable_id', $bob->id)->count())->toBe(1);
    Queue::assertPushed(DeleteStoredObjects::class);
});

test('confirming the password for the download sends the browser there instead of handing the file to the form', function () {
    $alice = User::factory()->withTwoFactor()->create();

    $this->actingAs($alice)->get(route('export.download'))->assertRedirect(route('password.confirm'));

    $this->withHeader('X-Inertia', 'true')->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('export.download'));

    // Anything else is still an ordinary redirect.
    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect();
});

test('the export holds the user\'s data, none of anyone else\'s and no secrets', function () {
    $alice = User::factory()->withTwoFactor()->create(['name' => 'Alice']);
    $bob = User::factory()->create();
    seedAccount($alice, 'ALICE-CAR');
    seedAccount($bob, 'BOB-CAR');

    $response = $this->actingAs($alice)->withSession(['auth.password_confirmed_at' => time()])->get(route('export.download'));

    $response->assertOk()->assertHeader('content-disposition');
    $body = $response->streamedContent();
    $json = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

    expect($json['user']['name'])->toBe('Alice')
        ->and($json['vehicles'])->toHaveCount(1)
        ->and($json['documents'])->toHaveCount(1)
        ->and($json['reminders'])->toHaveCount(1)
        ->and($json['attachments'])->toHaveCount(1)
        ->and($body)->not->toContain('BOB-CAR')
        ->and($body)->not->toContain('k-ALICE-CAR')
        ->and($body)->not->toContain($alice->password)
        ->and($body)->not->toContain('two_factor');
});

test('the export needs a confirmed password and a login, and can be downloaded once a day', function () {
    $alice = User::factory()->withTwoFactor()->create();
    $this->get(route('export.download'))->assertRedirect(route('login'));
    $this->actingAs($alice)->get(route('export.download'))->assertRedirect(route('password.confirm'));
    $this->actingAs($alice)->get(route('export.edit'))->assertRedirect(route('password.confirm'));
    $this->withSession(['auth.password_confirmed_at' => time()])->get(route('export.edit'))->assertOk();

    $this->withSession(['auth.password_confirmed_at' => time()]);
    $this->get(route('export.download'))->assertOk();
    $this->get(route('export.download'))->assertStatus(429);

    $this->travel(23)->hours();
    $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
    $this->get(route('export.download'))->assertStatus(429);

    $this->travel(2)->hours();
    $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
    $this->get(route('export.download'))->assertOk();
});

test('the legal pages point to the issue tracker, unless it is switched off', function () {
    config()->set('honk.repository_url', 'https://example.test/me/honk');
    $this->get(route('terms'))->assertInertia(fn ($page) => $page->where('sections.6.body.1', 'Bugs, questions and ideas: open an issue at https://example.test/me/honk/issues.'));

    config()->set('honk.repository_url', '');
    $this->get(route('terms'))->assertInertia(fn ($page) => $page->has('sections.6.body', 1));
});

test('the legal pages are public and show the operator', function () {
    config()->set('honk.operator', ['name' => 'Acme Garage', 'email' => 'help@acme.test', 'address' => null]);
    config()->set('honk.repository_url', '');

    $this->get(route('privacy'))->assertOk()->assertInertia(fn ($page) => $page->component('legal/show')
        ->where('title', 'Privacy policy')->where('sections.0.body.0', 'Acme Garage runs this Honk service and is responsible for your data. Questions, requests and complaints: help@acme.test.')
        ->has('sections.0.body', 1));
    $this->withHeader('Accept-Language', 'nl')->get(route('terms'))->assertOk()->assertInertia(fn ($page) => $page->where('title', 'Gebruiksvoorwaarden'));
    $this->withHeader('Accept-Language', 'nl')->get(route('privacy'))->assertOk()->assertInertia(fn ($page) => $page->where('title', 'Privacybeleid')->has('sections', 9));
});
