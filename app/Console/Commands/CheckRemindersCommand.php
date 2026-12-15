<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Reminders\Actions\CheckReminders;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('honk:check-reminders')]
#[Description('Create the notifications that are due today and send the digest')]
final class CheckRemindersCommand extends Command
{
    public function handle(CheckReminders $check): int
    {
        $check->handle(CarbonImmutable::today());

        $this->info('Reminders checked.');

        return self::SUCCESS;
    }
}
