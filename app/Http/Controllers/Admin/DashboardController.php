<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\Admin\AdminDashboardData;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $ready = Attachment::query()->where('status', AttachmentStatus::Ready);

        return Inertia::render('admin/dashboard', new AdminDashboardData(
            users: User::query()->count(),
            verified: User::query()->whereNotNull('email_verified_at')->count(),
            new_7_days: User::query()->where('created_at', '>=', now()->subDays(7))->count(),
            new_30_days: User::query()->where('created_at', '>=', now()->subDays(30))->count(),
            active_7_days: User::query()->where('last_active_at', '>=', now()->subDays(7))->count(),
            active_30_days: User::query()->where('last_active_at', '>=', now()->subDays(30))->count(),
            suspended: User::query()->whereNotNull('suspended_at')->count(),
            vehicles: Vehicle::query()->count(),
            attachments: (clone $ready)->count(),
            storage_bytes: (int) (clone $ready)->sum('size_bytes'),
            queued_jobs: DB::table('jobs')->count(),
            failed_jobs: DB::table('failed_jobs')->count(),
            stale_uploads: Attachment::query()->where('status', '!=', AttachmentStatus::Ready)->where('created_at', '<', now()->subDay())->count(),
            registration_open: config()->boolean('honk.registration'),
            two_factor_required: config()->boolean('honk.require_two_factor'),
        ));
    }
}
