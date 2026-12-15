<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Data;

use App\Modules\Reminders\Enums\ReminderUnit;
use App\Modules\Reminders\Models\Reminder;
use App\Support\Today;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ReminderData extends Data
{
    public function __construct(
        public readonly int $amount,
        public readonly ReminderUnit $unit,
    ) {}

    /**
     * The longest notice first.
     *
     * @param  Collection<int, Reminder>  $reminders
     * @return list<self>
     */
    public static function listOf(Collection $reminders): array
    {
        $today = Today::date();

        return array_values($reminders
            ->sortBy(fn (Reminder $reminder): string => $reminder->remindOn($today)->toDateString())
            ->map(fn (Reminder $reminder): self => new self($reminder->amount, $reminder->unit))
            ->all());
    }
}
