<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Jobs;

use App\Models\User;
use App\Modules\Reminders\Actions\CheckReminders;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CheckUserReminders implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly int $userId, public readonly string $date) {}

    public function handle(CheckReminders $check): void
    {
        $user = User::query()->find($this->userId);

        if ($user instanceof User && ! $user->isSuspended()) {
            $check->forUser($user, CarbonImmutable::parse($this->date));
        }
    }
}
