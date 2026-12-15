<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Actions;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Jobs\CheckUserReminders;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Reminders\Notifications\DailyDigest;
use App\Modules\Reminders\Notifications\ItemDue;
use App\Modules\Reminders\ReminderCheck;
use App\Modules\Vehicles\Data\DueItemData;
use App\Modules\Vehicles\Data\ServiceIntervalData;
use App\Modules\Vehicles\Enums\ServiceStatus;
use App\Modules\Vehicles\Models\ServiceInterval;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Traits\Localizable;

/**
 * Creates the notifications that are new today and sends one digest of them.
 */
final class CheckReminders
{
    use Localizable;

    public function handle(CarbonImmutable $today): void
    {
        foreach (User::query()->whereNull('suspended_at')->get() as $user) {
            $this->forUser($user, $today);
        }
    }

    /**
     * Queues the check for every user whose local reminder hour it is right now.
     */
    public function dispatchDue(CarbonImmutable $now): void
    {
        User::query()->whereNull('suspended_at')->whereNotNull('email_verified_at')
            ->chunkById(500, function ($users) use ($now): void {
                foreach ($users as $user) {
                    if ($user->localNow($now)->hour === User::REMINDER_HOUR) {
                        CheckUserReminders::dispatch($user->id, $user->localNow($now)->toDateString());
                    }
                }
            });
    }

    public function forUser(User $user, CarbonImmutable $today): void
    {
        /** @var list<array{title: string, message: string, url: string}> $items */
        $items = $this->withLocale($user->locale, fn (): array => DB::transaction(fn (): array => [
            ...$this->serviceIntervals($user, $today),
            ...$this->documents($user, $today),
            ...$this->recurringExpenses($user, $today),
        ]));

        // Outside the transaction: a failing mail server must not undo the web notifications.
        if ($items !== []) {
            $digest = new DailyDigest($items);

            if ($digest->via($user) !== []) {
                $user->notify($digest);
            }
        }
    }

    /**
     * @return list<array{title: string, message: string, url: string}>
     */
    private function serviceIntervals(User $user, CarbonImmutable $today): array
    {
        $items = [];

        foreach ($user->vehicles()->active()->get() as $vehicle) {
            $models = $vehicle->serviceIntervals()->get()->keyBy('id');

            foreach (ServiceIntervalData::listFor($vehicle, $today) as $data) {
                $interval = $models->get($data->id);
                $due = DueItemData::fromInterval($data, $vehicle);

                if (! $interval instanceof ServiceInterval) {
                    continue;
                }

                if ($due === null) {
                    $interval->forceFill(['notified_status' => null])->save();

                    continue;
                }

                if ($interval->notified_status === $data->status) {
                    continue;
                }

                $overdueBy = DueItemData::overdueBy($data);
                $message = $data->status === ServiceStatus::Overdue
                    ? __(':title is overdue (:detail)', [
                        'title' => $due->title,
                        'detail' => $overdueBy === null ? $due->detail : __('by :amount', ['amount' => $overdueBy]),
                    ])
                    : __(':title is due soon (:detail)', ['title' => $due->title, 'detail' => $due->detail]);

                $items[] = $this->notify($user, 'service', $due->title, $message, $due->url, $vehicle->name);
                $interval->forceFill(['notified_status' => $data->status])->save();
            }
        }

        return $items;
    }

    /**
     * @return list<array{title: string, message: string, url: string}>
     */
    private function documents(User $user, CarbonImmutable $today): array
    {
        $items = [];
        $documents = $user->documents()->with(['vehicle', 'reminders'])->whereNotNull('expires_on')->get();

        foreach ($documents as $document) {
            if ($document->vehicle?->archived_at !== null) {
                continue;
            }

            $item = $this->checkDated(
                $user, $document, $document->expires_on, $today,
                kind: 'document',
                title: $document->title,
                url: route('documents.index', absolute: false),
                vehicleName: $document->vehicle?->name,
                ahead: fn (string $time): string => __(':title expires in :time', ['title' => $document->title, 'time' => $time]),
                onTheDay: fn (int $daysAgo): string => $daysAgo === 0
                    ? __(':title expired today', ['title' => $document->title])
                    : trans_choice(':title expired :count day ago|:title expired :count days ago', $daysAgo, ['title' => $document->title]),
            );

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return list<array{title: string, message: string, url: string}>
     */
    private function recurringExpenses(User $user, CarbonImmutable $today): array
    {
        $items = [];

        foreach ($user->recurringExpenses()->with(['vehicle', 'reminders'])->get() as $recurring) {
            $name = $recurring->description.' ('.Format::money($recurring->amount_cents, $user->currency).')';

            $item = $this->checkDated(
                $user, $recurring, $recurring->schedule()->nextAfter($today->subDay()), $today,
                kind: 'recurring',
                title: $recurring->description,
                url: route('recurring.index', absolute: false),
                vehicleName: $recurring->vehicle?->name,
                ahead: fn (string $time): string => __(':name is charged in :time', ['name' => $name, 'time' => $time]),
                onTheDay: fn (): string => __(':name is charged today', ['name' => $name]),
            );

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * One notification at most, even when several reminders come due on the same day.
     *
     * @param  \Closure(string): string  $ahead
     * @param  \Closure(int): string  $onTheDay
     * @return array{title: string, message: string, url: string}|null
     */
    private function checkDated(
        User $user,
        Document|RecurringExpense $item,
        ?CarbonImmutable $event,
        CarbonImmutable $today,
        string $kind,
        string $title,
        string $url,
        ?string $vehicleName,
        \Closure $ahead,
        \Closure $onTheDay,
    ): ?array {
        if ($event === null) {
            return null;
        }

        $date = $event->toDateString();
        $due = ReminderCheck::due(
            $date,
            array_values($item->reminders->map(fn (Reminder $reminder): array => [
                'id' => $reminder->id,
                'amount' => $reminder->amount,
                'unit' => $reminder->unit,
                'notified_for' => $reminder->notified_for?->toDateString(),
            ])->all()),
            $item->notified_for?->toDateString(),
            $today,
        );

        $fired = $item->reminders->whereIn('id', $due['reminders']);

        if ($due['on_the_day']) {
            $message = $onTheDay((int) $event->diffInDays($today));
            $item->forceFill(['notified_for' => $date])->save();
        } elseif ($fired->isNotEmpty()) {
            // "1 month" on the reminder's own day, the exact days when it fires late.
            $exact = $fired->first(fn (Reminder $reminder): bool => $reminder->remindOn($event)->isSameDay($today));
            $days = (int) $today->diffInDays($event);
            $message = $ahead($exact !== null ? $exact->unit->label($exact->amount) : trans_choice(':count day|:count days', $days));
        } else {
            return null;
        }

        foreach ($fired as $reminder) {
            $reminder->update(['notified_for' => $date]);
        }

        return $this->notify($user, $kind, $title, $message, $url, $vehicleName);
    }

    /**
     * @return array{title: string, message: string, url: string}
     */
    private function notify(User $user, string $kind, string $title, string $message, string $url, ?string $vehicleName): array
    {
        $user->notify(new ItemDue($kind, $title, $message, $url, $vehicleName));

        return ['title' => $title, 'message' => $message, 'url' => $url];
    }
}
