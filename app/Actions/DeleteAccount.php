<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Support\Facades\DB;

/**
 * Removes a user, everything they own and their files.
 */
final class DeleteAccount
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            Attachment::discard(Attachment::query()->where('user_id', $user->id));

            // Polymorphic rows have no foreign key, so they would survive the cascade.
            foreach ([Document::class, RecurringExpense::class] as $class) {
                Reminder::query()->where('remindable_type', (new $class)->getMorphClass())
                    ->whereIn('remindable_id', $class::query()->where('user_id', $user->id)->select('id'))->delete();
            }
            $user->notifications()->delete();

            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $user->delete();
        });
    }
}
