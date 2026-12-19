<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteAccount;
use App\Actions\InviteUser;
use App\Data\Admin\AdminUserData;
use App\Data\Admin\AdminUserPageData;
use App\Data\Admin\AdminUsersPageData;
use App\Data\Admin\AuditLogData;
use App\Data\StorageKindData;
use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteUserRequest;
use App\Http\Requests\Admin\InviteUserRequest;
use App\Http\Requests\Admin\QuotaRequest;
use App\Http\Requests\Admin\RoleRequest;
use App\Http\Requests\Admin\SuspendRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use App\Notifications\AccountDeleted;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    private const array FILTERS = ['all', 'unverified', 'suspended', 'admins', 'near_quota'];

    private const array SORTS = ['created', 'storage', 'active'];

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $filter = in_array($request->string('filter')->toString(), self::FILTERS, true) ? $request->string('filter')->toString() : 'all';
        $sort = in_array($request->string('sort')->toString(), self::SORTS, true) ? $request->string('sort')->toString() : 'created';

        $query = User::query()->withUsage();

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn (Builder $q) => $q->whereRaw("lower(name) like lower(?) escape '\\'", [$like])->orWhereRaw("lower(email) like lower(?) escape '\\'", [$like]));
        }

        match ($filter) {
            'unverified' => $query->whereNull('email_verified_at'),
            'suspended' => $query->whereNotNull('suspended_at'),
            'admins' => $query->where('role', UserRole::Admin),
            'near_quota' => $query->whereRaw(
                '(select coalesce(sum(size_bytes), 0) from attachments where attachments.user_id = users.id and attachments.status in (?, ?)) * 100 > coalesce(users.storage_quota_bytes, ?) * 80',
                [AttachmentStatus::Pending->value, AttachmentStatus::Ready->value, config()->integer('honk.limits.storage_bytes')],
            ),
            default => null,
        };

        match ($sort) {
            'storage' => $query->orderByDesc('storage_used'),
            'active' => $query->orderByRaw('last_active_at is null')->orderByDesc('last_active_at'),
            default => $query->orderByDesc('created_at'),
        };

        $page = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return Inertia::render('admin/users/index', new AdminUsersPageData(
            users: array_values($page->getCollection()->map(AdminUserData::fromModel(...))->all()),
            page: $page->currentPage(),
            last_page: $page->lastPage(),
            total: $page->total(),
            search: $search,
            filter: $filter,
            sort: $sort,
        ));
    }

    public function show(User $user, #[CurrentUser] User $admin): Response
    {
        $subject = User::query()->withUsage()->findOrFail($user->id);
        $ready = Attachment::query()->where('user_id', $user->id)->where('status', AttachmentStatus::Ready);

        $kinds = array_values(array_filter(array_map(
            fn (AttachmentKind $kind): StorageKindData => new StorageKindData($kind, (clone $ready)->where('kind', $kind)->count(), (int) (clone $ready)->where('kind', $kind)->sum('size_bytes')),
            AttachmentKind::cases(),
        ), fn (StorageKindData $row): bool => $row->count > 0));

        $activity = AuditLog::query()->with('actor')->where('subject_id', $user->id)->latest('id')->limit(10)->get();

        return Inertia::render('admin/users/show', new AdminUserPageData(
            user: AdminUserData::fromModel($subject),
            locale: $subject->locale,
            expenses_count: Expense::query()->where('user_id', $user->id)->count(),
            documents_count: Document::query()->where('user_id', $user->id)->count(),
            attachments_count: (clone $ready)->count(),
            terms_accepted_at: $subject->terms_accepted_at?->toIso8601String(),
            kinds: $kinds,
            activity: array_values($activity->map(AuditLogData::fromModel(...))->all()),
            is_self: $user->is($admin),
        ));
    }

    public function invite(InviteUserRequest $request, InviteUser $inviteUser, #[CurrentUser] User $admin): RedirectResponse
    {
        $inviteUser->handle($admin, $request->string('email')->toString());

        return $this->done(__('Invitation sent.'));
    }

    /** Silent, unlike deleting: there was never an account in use to give a reason about. */
    public function revokeInvitation(User $user, DeleteAccount $deleteAccount, #[CurrentUser] User $admin): RedirectResponse
    {
        if (! $user->isInvited()) {
            return $this->refuse(__('This invitation has already been accepted.'));
        }

        AuditLog::record($admin, AuditAction::InvitationRevoked, $user);
        $deleteAccount->handle($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation revoked.')]);

        return to_route('admin.users.index');
    }

    public function suspend(SuspendRequest $request, User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        if ($user->is($admin) || $user->isAdmin()) {
            return $this->refuse(__('Admins cannot be suspended. Remove the admin role first.'));
        }

        $reason = $request->string('reason')->toString();
        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();
        // Signs them out everywhere.
        DB::table('sessions')->where('user_id', $user->id)->delete();
        AuditLog::record($admin, AuditAction::UserSuspended, $user, ['reason' => $reason]);

        return $this->done(__('User suspended.'));
    }

    public function unsuspend(User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        AuditLog::record($admin, AuditAction::UserUnsuspended, $user);

        return $this->done(__('User unsuspended.'));
    }

    public function quota(QuotaRequest $request, User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        $megabytes = $request->filled('megabytes') ? $request->integer('megabytes') : null;
        $user->forceFill(['storage_quota_bytes' => $megabytes === null ? null : $megabytes * 1024 * 1024])->save();
        AuditLog::record($admin, AuditAction::QuotaChanged, $user, ['megabytes' => $megabytes ?? 'default']);

        return $this->done(__('Storage quota saved.'));
    }

    public function verification(User $user, InviteUser $inviteUser, #[CurrentUser] User $admin): RedirectResponse
    {
        // A verification email needs a login, which someone who was only invited does not have yet.
        if ($user->isInvited()) {
            $inviteUser->handle($admin, $user->email);

            return $this->done(__('Invitation sent.'));
        }

        if ($user->hasVerifiedEmail()) {
            return $this->refuse(__('This email address is already verified.'));
        }

        $user->sendEmailVerificationNotification();
        AuditLog::record($admin, AuditAction::VerificationResent, $user);

        return $this->done(__('Verification email sent.'));
    }

    public function role(RoleRequest $request, User $user, #[CurrentUser] User $admin): RedirectResponse
    {
        $role = UserRole::from($request->string('role')->toString());

        if ($role === $user->role) {
            return $this->done(__('Nothing changed.'));
        }

        if ($role === UserRole::User && ($user->is($admin) || User::query()->where('role', UserRole::Admin)->count() <= 1)) {
            return $this->refuse(__('You cannot remove the admin role from yourself or from the last admin.'));
        }

        $user->forceFill(['role' => $role])->save();
        AuditLog::record($admin, $role === UserRole::Admin ? AuditAction::UserPromoted : AuditAction::UserDemoted, $user);

        return $this->done(__('Role saved.'));
    }

    public function destroy(DeleteUserRequest $request, User $user, DeleteAccount $deleteAccount, #[CurrentUser] User $admin): RedirectResponse
    {
        if ($user->is($admin) || $user->isAdmin()) {
            return $this->refuse(__('Admins cannot be deleted. Remove the admin role first.'));
        }

        $reason = $request->string('reason')->toString();

        // Before the user is gone, so that the log keeps who it was.
        AuditLog::record($admin, AuditAction::UserDeleted, $user, ['reason' => $reason]);
        $deleteAccount->handle($user);
        Notification::route('mail', $user->email)->notify((new AccountDeleted($reason))->locale($user->locale));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('admin.users.index');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function refuse(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}
