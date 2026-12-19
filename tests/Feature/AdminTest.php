<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AccountDeleted;
use App\Notifications\AccountInvitation;
use App\Notifications\VerifyEmailQueued;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-14 12:00:00');
    $this->admin = User::factory()->withTwoFactor()->create(['name' => 'Boss', 'email' => 'boss@example.com']);
    $this->admin->forceFill(['role' => UserRole::Admin])->save();
    $this->member = User::factory()->withTwoFactor()->create(['name' => 'Member', 'email' => 'member@example.com']);
});

function pending(User $user, int $bytes, string $status = 'ready'): void
{
    $vehicle = vehicleFor($user, 'V'.$user->id.$bytes);
    DB::table('attachments')->insert([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicle->id, 'object_key' => 'k'.$bytes.$status,
        'original_name' => 'f', 'mime_type' => 'image/jpeg', 'kind' => 'image', 'size_bytes' => $bytes, 'status' => $status,
        'created_at' => now()->subDays(2), 'updated_at' => now(),
    ]);
}

test('the admin area is hidden from guests and normal users and open to admins', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->actingAs($this->member)->get(route('admin.dashboard'))->assertNotFound();
    $this->actingAs($this->member)->get(route('admin.users.index'))->assertNotFound();
    $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
});

test('admins must have two-factor even when the instance does not require it', function () {
    config()->set('honk.require_two_factor', false);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('security.edit'));
});

test('the shared props tell the interface who is an admin', function () {
    $this->actingAs($this->admin)->get(route('vehicles.index'))->assertInertia(fn (Assert $page) => $page->where('auth.user.is_admin', true));
    $this->actingAs($this->member)->get(route('vehicles.index'))->assertInertia(fn (Assert $page) => $page->where('auth.user.is_admin', false));
});

test('the dashboard counts users, usage and queue health', function () {
    User::factory()->unverified()->create(['created_at' => now()->subDays(3)]);
    $this->member->forceFill(['last_active_at' => now()->subDays(2), 'suspended_at' => now()])->save();
    pending($this->member, 500);
    pending($this->member, 200, 'pending');
    DB::table('failed_jobs')->insert(['uuid' => 'u1', 'connection' => 'x', 'queue' => 'x', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);

    $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('users', 3)->where('verified', 2)->where('suspended', 1)->where('new_7_days', 3)
        ->where('active_7_days', 2)->where('vehicles', 2)->where('attachments', 1)->where('storage_bytes', 500)
        ->where('failed_jobs', 1)->where('stale_uploads', 1)->where('registration_open', false)->where('two_factor_required', true));
});

test('the user list searches, filters and shows usage without a query per user', function () {
    $other = User::factory()->unverified()->create(['name' => '100% Real', 'email' => 'real@example.com']);
    pending($this->member, 900);
    pending($this->member, 100);
    foreach (range(1, 10) as $i) {
        User::factory()->create();
    }
    $this->actingAs($this->admin);

    DB::enableQueryLog();
    $this->get(route('admin.users.index'))->assertInertia(fn (Assert $page) => $page->component('admin/users/index')->has('users', 13));
    expect(count(DB::getQueryLog()))->toBeLessThan(15);
    DB::disableQueryLog();

    $this->get(route('admin.users.index', ['search' => '100%']))->assertInertia(fn (Assert $page) => $page
        ->has('users', 1)->where('users.0.id', $other->id));
    $this->get(route('admin.users.index', ['filter' => 'unverified']))->assertInertia(fn (Assert $page) => $page->has('users', 1));
    $this->get(route('admin.users.index', ['filter' => 'admins']))->assertInertia(fn (Assert $page) => $page->has('users', 1)->where('users.0.email', 'boss@example.com'));

    $this->member->forceFill(['storage_quota_bytes' => 1000])->save();
    $this->get(route('admin.users.index', ['filter' => 'near_quota']))->assertInertia(fn (Assert $page) => $page
        ->has('users', 1)->where('users.0.id', $this->member->id)->where('users.0.storage_used_bytes', 1000)->where('users.0.vehicles_count', 2));
    $this->get(route('admin.users.index', ['sort' => 'storage']))->assertInertia(fn (Assert $page) => $page->where('users.0.id', $this->member->id));
});

test('the user page shows account data, never the user\'s records', function () {
    vehicleFor($this->member, 'SECRET-CAR');
    pending($this->member, 300);

    $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->member));

    $response->assertInertia(fn (Assert $page) => $page->component('admin/users/show')
        ->where('user.email', 'member@example.com')->where('attachments_count', 1)->where('kinds.0.bytes', 300)->where('is_self', false));
    expect($response->getContent())->not->toContain('SECRET-CAR');
});

test('suspending needs a reason, signs the user out everywhere and is logged', function () {
    DB::table('sessions')->insert(['id' => 's1', 'user_id' => $this->member->id, 'payload' => '', 'last_activity' => time()]);
    $this->actingAs($this->admin);

    $this->post(route('admin.users.suspend', $this->member), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post(route('admin.users.suspend', $this->member), ['reason' => 'Spam'])->assertSessionHasNoErrors();

    expect($this->member->refresh()->isSuspended())->toBeTrue()
        ->and($this->member->suspension_reason)->toBe('Spam')
        ->and(DB::table('sessions')->where('user_id', $this->member->id)->count())->toBe(0)
        ->and(AuditLog::query()->sole())->action->toBe(AuditAction::UserSuspended)->actor_id->toBe($this->admin->id)->subject_label->toBe('member@example.com');

    $this->delete(route('admin.users.unsuspend', $this->member));
    expect($this->member->refresh()->isSuspended())->toBeFalse()->and(AuditLog::query()->count())->toBe(2);
});

test('admins cannot be suspended or deleted, not even by themselves', function () {
    $second = User::factory()->withTwoFactor()->create();
    $second->forceFill(['role' => UserRole::Admin])->save();
    $this->actingAs($this->admin);

    $this->post(route('admin.users.suspend', $second), ['reason' => 'x']);
    $this->post(route('admin.users.suspend', $this->admin), ['reason' => 'x']);
    $this->delete(route('admin.users.destroy', $second), ['email' => $second->email]);
    $this->delete(route('admin.users.destroy', $this->admin), ['email' => $this->admin->email]);

    expect(User::query()->count())->toBe(3)
        ->and($second->refresh()->isSuspended())->toBeFalse()
        ->and(AuditLog::query()->count())->toBe(0);
});

test('the storage quota can be overridden and reset', function () {
    $this->actingAs($this->admin);

    $this->patch(route('admin.users.quota', $this->member), ['megabytes' => 5])->assertSessionHasNoErrors();
    expect($this->member->refresh()->storage_quota_bytes)->toBe(5 * 1024 * 1024);

    $this->patch(route('admin.users.quota', $this->member), ['megabytes' => ''])->assertSessionHasNoErrors();
    expect($this->member->refresh()->storage_quota_bytes)->toBeNull();

    $this->patch(route('admin.users.quota', $this->member), ['megabytes' => -1])->assertSessionHasErrors('megabytes');
    $this->patch(route('admin.users.quota', $this->member), ['megabytes' => 'lots'])->assertSessionHasErrors('megabytes');
    expect(AuditLog::query()->where('action', AuditAction::QuotaChanged)->count())->toBe(2);
});

test('verification mail can be resent to unverified users only', function () {
    Notification::fake();
    $unverified = User::factory()->unverified()->create();
    $this->actingAs($this->admin);

    $this->post(route('admin.users.verification', $unverified));
    $this->post(route('admin.users.verification', $this->member));

    Notification::assertSentTo($unverified, VerifyEmailQueued::class);
    Notification::assertNotSentTo($this->member, VerifyEmailQueued::class);
    expect(AuditLog::query()->count())->toBe(1);
});

test('roles can be changed but the last admin and yourself stay', function () {
    $this->actingAs($this->admin);

    $this->patch(route('admin.users.role', $this->member), ['role' => 'admin'])->assertSessionHasNoErrors();
    expect($this->member->refresh()->isAdmin())->toBeTrue();

    $this->patch(route('admin.users.role', $this->admin), ['role' => 'user']);
    expect($this->admin->refresh()->isAdmin())->toBeTrue();

    $this->patch(route('admin.users.role', $this->member), ['role' => 'user']);
    expect($this->member->refresh()->isAdmin())->toBeFalse();

    $this->patch(route('admin.users.role', $this->member), ['role' => 'root'])->assertSessionHasErrors('role');
    expect(AuditLog::query()->pluck('action')->all())->toBe([AuditAction::UserPromoted, AuditAction::UserDemoted]);
});

test('deleting a user needs their email and a reason, removes everything and mails them', function () {
    Queue::fake();
    Notification::fake();
    $this->member->forceFill(['locale' => 'nl'])->save();
    pending($this->member, 300);
    $this->actingAs($this->admin);

    $this->delete(route('admin.users.destroy', $this->member), ['email' => 'wrong@example.com', 'reason' => 'Spam'])->assertSessionHasErrors('email');
    $this->delete(route('admin.users.destroy', $this->member), ['email' => 'member@example.com'])->assertSessionHasErrors('reason');
    Notification::assertNothingSent();
    expect(User::query()->whereKey($this->member->id)->exists())->toBeTrue();

    $this->delete(route('admin.users.destroy', $this->member), ['email' => 'member@example.com', 'reason' => 'Spam'])->assertRedirect(route('admin.users.index'));

    expect(User::query()->whereKey($this->member->id)->exists())->toBeFalse()
        ->and(DB::table('vehicles')->where('user_id', $this->member->id)->count())->toBe(0)
        ->and(DB::table('attachments')->where('user_id', $this->member->id)->count())->toBe(0)
        ->and(AuditLog::query()->sole())->action->toBe(AuditAction::UserDeleted)->subject_label->toBe('member@example.com')->meta->toBe(['reason' => 'Spam']);

    Notification::assertSentOnDemand(AccountDeleted::class, function (AccountDeleted $mail, array $channels, AnonymousNotifiable $to) {
        app()->setLocale((string) $mail->locale);
        $message = $mail->toMail($to);

        return $to->routes['mail'] === 'member@example.com' && $message->subject === 'Je account is verwijderd' && in_array('Reden: Spam', $message->introLines, true);
    });
});

test('an admin can invite someone while registration is closed, and resend the link', function () {
    Notification::fake();
    config(['honk.registration' => false]);

    $this->actingAs($this->member)->post(route('admin.users.invite'), ['email' => 'new@example.com'])->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.users.invite'), ['email' => 'nope'])->assertSessionHasErrors('email');
    $this->post(route('admin.users.invite'), ['email' => 'member@example.com'])->assertSessionHasErrors('email');
    $this->post(route('admin.users.invite'), ['email' => 'New@Example.com'])->assertSessionHasNoErrors();

    $invited = User::query()->where('email', 'new@example.com')->sole();
    expect($invited->isInvited())->toBeTrue()
        ->and($invited->categories()->count())->toBeGreaterThan(0)
        ->and(AuditLog::query()->sole()->action)->toBe(AuditAction::UserInvited);

    $this->post(route('admin.users.invite'), ['email' => 'new@example.com'])->assertSessionHasNoErrors();
    $this->post(route('admin.users.verification', $invited))->assertSessionHasNoErrors();

    expect(User::query()->count())->toBe(3);
    Notification::assertSentToTimes($invited, AccountInvitation::class, 3);
});

test('an invitation link creates the account once', function () {
    Notification::fake();
    $this->actingAs($this->admin)->post(route('admin.users.invite'), ['email' => 'new@example.com']);
    auth()->logout();

    $invited = User::query()->where('email', 'new@example.com')->sole();
    $link = (new AccountInvitation)->toMail($invited)->actionUrl;
    $input = ['name' => 'Newcomer', 'password' => 'a-Long-passw0rd!', 'password_confirmation' => 'a-Long-passw0rd!', 'terms' => '1', 'timezone' => 'Europe/London'];

    $this->get(route('invitation.show', $invited))->assertForbidden();
    $this->get($link)->assertInertia(fn (Assert $page) => $page->component('auth/AcceptInvitation')->where('email', 'new@example.com'));
    $this->post($link, [...$input, 'terms' => '0'])->assertSessionHasErrors('terms');
    $this->post($link, $input)->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($invited);
    expect($invited->refresh())->name->toBe('Newcomer')->currency->toBe('GBP')
        ->and($invited->hasVerifiedEmail())->toBeTrue()
        ->and($invited->terms_accepted_at)->not->toBeNull();

    auth()->logout();
    $this->post($link, $input)->assertForbidden();
});

test('an invitation can be revoked without any email, but an account in use cannot', function () {
    Notification::fake();
    $this->actingAs($this->admin)->post(route('admin.users.invite'), ['email' => 'new@example.com']);
    $invited = User::query()->where('email', 'new@example.com')->sole();

    $this->delete(route('admin.users.invitation.destroy', $this->member));
    $this->delete(route('admin.users.invitation.destroy', $invited))->assertRedirect(route('admin.users.index'));

    expect(User::query()->pluck('email')->all())->toEqualCanonicalizing(['boss@example.com', 'member@example.com'])
        ->and(AuditLog::query()->latest('id')->first())->action->toBe(AuditAction::InvitationRevoked)->subject_label->toBe('new@example.com');
    Notification::assertSentTimes(AccountInvitation::class, 1);
    Notification::assertSentTimes(AccountDeleted::class, 0);
});

test('an invitation link expires', function () {
    $invited = User::factory()->unverified()->create();
    $invited->forceFill(['invited_at' => now()])->save();
    $link = URL::temporarySignedRoute('invitation.show', now()->addDays(AccountInvitation::VALID_DAYS), ['user' => $invited->id]);

    CarbonImmutable::setTestNow(now()->addDays(8));

    $this->get($link)->assertForbidden();
});

test('the activity page lists the log and filters by action', function () {
    AuditLog::record($this->admin, AuditAction::UserSuspended, $this->member, ['reason' => 'Spam']);
    AuditLog::record($this->admin, AuditAction::QuotaChanged, $this->member, ['megabytes' => 5]);
    $this->actingAs($this->admin);

    $this->get(route('admin.activity'))->assertInertia(fn (Assert $page) => $page->component('admin/activity')->has('logs', 2)->where('logs.0.detail', '5'));
    $this->get(route('admin.activity', ['action' => 'user.suspended']))->assertInertia(fn (Assert $page) => $page
        ->has('logs', 1)->where('logs.0.actor', 'boss@example.com')->where('logs.0.detail', 'Spam'));
});

test('last activity is stored at most once an hour', function () {
    $this->actingAs($this->member)->get(route('vehicles.index'));
    expect($this->member->refresh()->last_active_at?->toDateTimeString())->toBe('2026-12-14 12:00:00');

    CarbonImmutable::setTestNow('2026-12-14 12:30:00');
    $this->get(route('vehicles.index'));
    expect($this->member->refresh()->last_active_at?->toDateTimeString())->toBe('2026-12-14 12:00:00');

    CarbonImmutable::setTestNow('2026-12-14 13:05:00');
    $this->get(route('vehicles.index'));
    expect($this->member->refresh()->last_active_at?->toDateTimeString())->toBe('2026-12-14 13:05:00');
});

test('old audit entries are pruned after two years', function () {
    AuditLog::record($this->admin, AuditAction::UserSuspended, $this->member);
    DB::table('audit_logs')->insert(['action' => 'user.suspended', 'created_at' => now()->subYears(3)]);

    $this->artisan('model:prune', ['--model' => [AuditLog::class]])->assertSuccessful();

    expect(AuditLog::query()->count())->toBe(1);
});
