<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Ledger\Actions\GenerateRecurringExpenses;
use App\Modules\Reminders\Actions\CheckReminders;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => app(GenerateRecurringExpenses::class)->handle())
    ->name('generate-recurring-expenses')
    ->daily();

// Uploads that were started and never finished, or rejected.
Schedule::call(fn () => Attachment::discard(Attachment::query()
    ->where('status', '!=', AttachmentStatus::Ready)
    ->where('created_at', '<', now()->subDay())))
    ->name('discard-stale-uploads')
    ->daily();

// Records deleted by a cascade in the database leave their files behind.
Schedule::call(fn () => Attachment::discard(Attachment::orphans()))
    ->name('discard-orphaned-attachments')
    ->daily();

// Hourly, so each user is checked at their own 19:00; the per-user work runs in the queue.
Schedule::call(fn () => app(CheckReminders::class)->dispatchDue(CarbonImmutable::now()))
    ->name('check-reminders')
    ->hourly();

Schedule::command('model:prune', ['--model' => [User::class]])
    ->name('prune-unverified-users')
    ->daily();

Schedule::command('model:prune', ['--model' => [AuditLog::class]])
    ->name('prune-audit-log')
    ->daily();
