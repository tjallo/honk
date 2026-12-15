<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Reminders\Actions\CheckReminders;
use App\Modules\Reminders\Jobs\CheckUserReminders;
use App\Modules\Reminders\Notifications\DailyDigest;
use App\Modules\Reminders\Notifications\ItemDue;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-14 19:00');
    Http::preventStrayRequests();
    $this->user = User::factory()->withTwoFactor()->create();
    $this->vehicle = vehicleFor($this->user);
});

function checkReminders(?string $on = null): void
{
    if ($on !== null) {
        CarbonImmutable::setTestNow("{$on} 19:00");
    }

    app(CheckReminders::class)->handle(CarbonImmutable::today());
}

function documentExpiring(User $user, string $date): Document
{
    $document = $user->documents()->create(['title' => 'Insurance policy', 'expires_on' => $date]);
    $document->reminders()->create(['amount' => 2, 'unit' => 'weeks']);

    return $document;
}

/**
 * @return list<string>
 */
function messages(User $user): array
{
    return $user->notifications()->get()->map(fn ($notification): string => $notification->data['message'])->sort()->values()->all();
}

test('an interval notifies once when due soon and once more when overdue', function () {
    $interval = $this->vehicle->serviceIntervals()->create(['name' => 'Engine oil', 'every_km' => 6000]);
    $this->vehicle->maintenanceRecords()->create(['date' => '2026-06-01', 'odometer_km' => 10000, 'title' => 'Oil'])
        ->serviceIntervals()->attach($interval);
    $this->vehicle->odometerReadings()->create(['date' => '2026-12-01', 'odometer_km' => 15500]);

    checkReminders();
    checkReminders();
    expect(messages($this->user))->toBe(['Engine oil is due soon (500 km left)']);

    $this->vehicle->odometerReadings()->create(['date' => '2026-12-14', 'odometer_km' => 16300]);
    checkReminders();

    expect(messages($this->user))->toBe(['Engine oil is due soon (500 km left)', 'Engine oil is overdue (by 300 km)']);
});

test('a document notifies at its reminder and on the day it expires', function () {
    documentExpiring($this->user, '2026-12-28');

    checkReminders();
    checkReminders();
    expect(messages($this->user))->toBe(['Insurance policy expires in 2 weeks']);

    checkReminders('2026-12-28');
    checkReminders('2026-12-29');

    expect(messages($this->user))->toBe(['Insurance policy expired today', 'Insurance policy expires in 2 weeks']);
});

test('a recurring expense reminds before every charge', function () {
    $category = $this->user->categories()->create(['name' => 'Road tax']);
    $recurring = $this->user->recurringExpenses()->create([
        'category_id' => $category->id, 'description' => 'Road tax', 'amount_cents' => 3800,
        'interval' => 'monthly', 'start_date' => '2026-12-18',
    ]);
    $recurring->reminders()->create(['amount' => 1, 'unit' => 'weeks']);

    checkReminders();
    checkReminders('2027-01-11');

    expect(messages($this->user))->toBe(["Road tax (€\u{00A0}38,00) is charged in 1 week", "Road tax (€\u{00A0}38,00) is charged in 4 days"]);
});

test('without channels there are web notifications but no digest', function () {
    Notification::fake();
    documentExpiring($this->user, '2026-12-20');

    checkReminders();

    Notification::assertSentTo($this->user, ItemDue::class);
    Notification::assertNotSentTo($this->user, DailyDigest::class);
});

test('the digest goes by email, and only when something is new', function () {
    Notification::fake();
    $this->user->update(['notify_mail' => true]);
    checkReminders();
    Notification::assertNothingSent();

    documentExpiring($this->user, '2026-12-20');
    checkReminders();

    Notification::assertSentTo($this->user, DailyDigest::class, fn (DailyDigest $digest, array $channels): bool => $channels === ['mail']);
});

test('the scheduler runs hourly and only queues users whose local hour is 19:00', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => $event->description === 'check-reminders');
    expect($event->expression)->toBe('0 * * * *');

    Queue::fake();
    $suspended = User::factory()->withTwoFactor()->create();
    $suspended->forceFill(['suspended_at' => now()])->save();
    $unverified = User::factory()->unverified()->create();

    // 18:00 UTC is 19:00 in Amsterdam in winter.
    app(CheckReminders::class)->dispatchDue(CarbonImmutable::parse('2026-12-14 18:00', 'UTC'));
    Queue::assertPushed(CheckUserReminders::class, 1);
    Queue::assertPushed(CheckUserReminders::class, fn (CheckUserReminders $job): bool => $job->userId === $this->user->id && $job->date === '2026-12-14');

    app(CheckReminders::class)->dispatchDue(CarbonImmutable::parse('2026-12-14 19:00', 'UTC'));
    app(CheckReminders::class)->dispatchDue(CarbonImmutable::parse('2026-12-14 12:00', 'UTC'));
    Queue::assertPushed(CheckUserReminders::class, 1);
});

test('running the user job twice on a day notifies once', function () {
    documentExpiring($this->user, '2026-12-20');

    foreach ([1, 2] as $ignored) {
        (new CheckUserReminders($this->user->id, '2026-12-14'))->handle(app(CheckReminders::class));
    }

    expect(messages($this->user))->toHaveCount(1);
});

test('the command runs the check', function () {
    documentExpiring($this->user, '2026-12-20');

    $this->artisan('honk:check-reminders')->assertSuccessful();

    expect(messages($this->user))->toHaveCount(1);
});

test('reminders are written in the language of the user, not of the app', function () {
    $this->user->forceFill(['locale' => 'nl'])->save();
    documentExpiring($this->user, '2026-12-28');

    checkReminders();

    expect(messages($this->user))->toBe(['Insurance policy verloopt over 2 weken'])
        ->and(app()->getLocale())->toBe('en');
});

test('a suspended user gets no reminders', function () {
    documentExpiring($this->user, '2026-12-20');
    $this->user->forceFill(['suspended_at' => now()])->save();

    checkReminders();

    expect($this->user->notifications()->count())->toBe(0);
});
