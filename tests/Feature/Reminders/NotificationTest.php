<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Reminders\Notifications\DailyDigest;
use App\Modules\Reminders\Notifications\ItemDue;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

test('notifications are listed, counted and marked read', function () {
    $this->user->notify(new ItemDue('document', 'Passport', 'Passport expires in 1 month', '/documents', null));
    $this->user->notify(new ItemDue('document', 'Licence', 'Licence expired today', '/documents', null));
    $first = $this->user->notifications()->first();

    $this->get(route('notifications.index'))->assertInertia(fn (Assert $page) => $page
        ->component('notifications/index')
        ->where('unreadNotifications', 2)
        ->has('notifications', 2)
        ->where('notifications.0.read', false));

    $this->post(route('notifications.read', $first->id))->assertRedirect('/documents');
    expect($this->user->unreadNotifications()->count())->toBe(1);

    $this->post(route('notifications.read-all'));
    expect($this->user->unreadNotifications()->count())->toBe(0);
});

test('someone else\'s notification is not found', function () {
    $other = User::factory()->create();
    $other->notify(new ItemDue('document', 'Passport', 'Passport', '/documents', null));

    $this->post(route('notifications.read', $other->notifications()->sole()->id))->assertNotFound();
    expect($other->unreadNotifications()->count())->toBe(1);
});

test('the email setting is saved', function () {
    $this->patch(route('notification-settings.update'), ['notify_mail' => '1'])->assertSessionHasNoErrors();
    expect($this->user->refresh()->notify_mail)->toBeTrue();

    $this->get(route('notification-settings.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/Notifications')
        ->where('notify_mail', true));

    $this->patch(route('notification-settings.update'), ['notify_mail' => '0']);
    expect($this->user->refresh()->notify_mail)->toBeFalse();
});

test('the test button uses the enabled channels', function () {
    Notification::fake();
    $this->post(route('notification-settings.test'));
    Notification::assertNothingSent();

    $this->user->update(['notify_mail' => true]);
    $this->post(route('notification-settings.test'));

    Notification::assertSentTo($this->user, DailyDigest::class, fn (DailyDigest $digest, array $channels): bool => $channels === ['mail']);
});

test('reminders are saved with a document, keeping what was already sent', function () {
    $input = ['title' => 'Passport', 'vehicle_id' => $this->vehicle->id, 'expires_on' => '2027-01-01', 'reminders' => [['amount' => 1, 'unit' => 'months'], ['amount' => 1, 'unit' => 'weeks']]];
    $this->post(route('documents.store'), $input)->assertSessionHasNoErrors();
    $document = Document::query()->sole();
    $document->reminders()->where('unit', 'months')->update(['notified_for' => '2027-01-01']);

    $this->put(route('documents.update', $document), [...$input, 'reminders' => [['amount' => 1, 'unit' => 'months'], ['amount' => 3, 'unit' => 'days']]]);

    expect($document->reminders()->pluck('unit')->map->value->sort()->values()->all())->toBe(['days', 'months'])
        ->and($document->reminders()->where('unit', 'months')->sole()->notified_for?->toDateString())->toBe('2027-01-01');

    $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page
        ->where('documents.0.reminders.0', ['amount' => 1, 'unit' => 'months']));

    $this->delete(route('documents.destroy', $document));
    expect(Reminder::query()->count())->toBe(0);
});

test('reminders are limited, distinct and well-formed', function (array $reminders, string $field) {
    $this->post(route('documents.store'), ['title' => 'Passport', 'vehicle_id' => $this->vehicle->id, 'reminders' => $reminders])->assertSessionHasErrors($field);

    expect(Document::query()->count())->toBe(0);
})->with([
    'twice the same' => [[['amount' => 1, 'unit' => 'weeks'], ['amount' => 1, 'unit' => 'weeks']], 'reminders'],
    'six' => [array_map(fn (int $n): array => ['amount' => $n, 'unit' => 'days'], range(1, 6)), 'reminders'],
    'unknown unit' => [[['amount' => 1, 'unit' => 'years']], 'reminders.0.unit'],
    'zero' => [[['amount' => 0, 'unit' => 'days']], 'reminders.0.amount'],
]);
