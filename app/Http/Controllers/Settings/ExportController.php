<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Export');
    }

    public function download(#[CurrentUser] User $user): StreamedResponse
    {
        // Here and not as route middleware: throttle runs before the password check, so a visit that only
        // asks for the password would already have used the day's download.
        abort_if(! RateLimiter::attempt("export:{$user->id}", 1, fn (): bool => true, 86400), 429);

        $vehicles = DB::table('vehicles')->where('user_id', $user->id)->select('id');
        $maintenance = DB::table('maintenance_records')->whereIn('vehicle_id', $vehicles)->select('id');

        // Rows are streamed one by one, so a very large account does not need much memory.
        $sections = [
            'categories' => DB::table('categories')->where('user_id', $user->id),
            'fuel_grades' => DB::table('fuel_grades')->where('user_id', $user->id),
            'vehicles' => DB::table('vehicles')->where('user_id', $user->id),
            'odometer_readings' => DB::table('odometer_readings')->whereIn('vehicle_id', $vehicles),
            'fuel_entries' => DB::table('fuel_entries')->whereIn('vehicle_id', $vehicles),
            'maintenance_records' => DB::table('maintenance_records')->whereIn('vehicle_id', $vehicles),
            'service_intervals' => DB::table('service_intervals')->whereIn('vehicle_id', $vehicles),
            'maintenance_record_service_interval' => DB::table('maintenance_record_service_interval')->whereIn('maintenance_record_id', $maintenance),
            'expenses' => DB::table('expenses')->where('user_id', $user->id),
            'recurring_expenses' => DB::table('recurring_expenses')->where('user_id', $user->id),
            'documents' => DB::table('documents')->where('user_id', $user->id),
            'reminders' => DB::table('reminders')->where(fn (Builder $query) => $query
                ->where(fn (Builder $q) => $q->where('remindable_type', (new Document)->getMorphClass())
                    ->whereIn('remindable_id', DB::table('documents')->where('user_id', $user->id)->select('id')))
                ->orWhere(fn (Builder $q) => $q->where('remindable_type', (new RecurringExpense)->getMorphClass())
                    ->whereIn('remindable_id', DB::table('recurring_expenses')->where('user_id', $user->id)->select('id')))),
            'attachments' => DB::table('attachments')->where('user_id', $user->id)->where('status', AttachmentStatus::Ready->value)
                ->select(['id', 'attachable_type', 'attachable_id', 'original_name', 'mime_type', 'kind', 'size_bytes', 'is_primary', 'created_at']),
        ];

        $header = [
            'exported_at' => now()->toIso8601String(),
            'note' => 'Amounts are in cents. Files are not included; download them one by one in Honk.',
            'user' => ['name' => $user->name, 'email' => $user->email, 'locale' => $user->locale, 'created_at' => $user->created_at?->toIso8601String()],
        ];

        return response()->streamDownload(function () use ($header, $sections): void {
            echo substr(json_encode($header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 0, -1);

            foreach ($sections as $name => $query) {
                echo ',"'.$name.'":[';
                $first = true;

                foreach ($query->orderBy($name === 'maintenance_record_service_interval' ? 'maintenance_record_id' : 'id')->cursor() as $row) {
                    echo ($first ? '' : ',').json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    $first = false;
                }

                echo ']';
            }

            echo '}';
        }, 'honk-export-'.now()->toDateString().'.json', ['Content-Type' => 'application/json']);
    }
}
