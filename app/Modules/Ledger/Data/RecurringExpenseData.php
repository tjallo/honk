<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use App\Modules\Ledger\Enums\Interval;
use App\Modules\Ledger\Enums\PaidTiming;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Data\ReminderData;
use App\Modules\Vehicles\Data\AttachmentData;
use App\Support\Today;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RecurringExpenseData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $description,
        public readonly int $category_id,
        public readonly string $category_name,
        public readonly ?int $vehicle_id,
        public readonly ?string $vehicle_name,
        public readonly int $amount_cents,
        public readonly Interval $interval,
        public readonly PaidTiming $paid,
        public readonly string $start_date,
        public readonly ?string $end_date,
        public readonly ?string $next_date,
        public readonly bool $has_entries,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
        /** @var list<ReminderData> */
        public readonly array $reminders,
    ) {}

    public static function fromModel(RecurringExpense $recurring): self
    {
        return new self(
            id: $recurring->id,
            description: $recurring->description,
            category_id: $recurring->category_id,
            category_name: $recurring->category->displayName(),
            vehicle_id: $recurring->vehicle_id,
            vehicle_name: $recurring->vehicle?->name,
            amount_cents: $recurring->amount_cents,
            interval: $recurring->interval,
            paid: $recurring->paid,
            start_date: $recurring->start_date->toDateString(),
            end_date: $recurring->end_date?->toDateString(),
            next_date: $recurring->schedule()->nextAfter(Today::date())?->toDateString(),
            has_entries: $recurring->expenses()->exists(),
            attachments: AttachmentData::ready($recurring->attachments),
            reminders: ReminderData::listOf($recurring->reminders),
        );
    }
}
