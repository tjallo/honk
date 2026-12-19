<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Category;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Notifications\ItemDue;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\ServiceInterval;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Two tenants, one attacker. Alice owns one of everything; Bob uses valid input for his own data
 * but points it at Alice's. Everything must be refused and nothing may change.
 * Adding a route with an id in the URL or the body? Add it to isolationCases() or exempt it below.
 */

/**
 * @return array<string, mixed>
 */
function tenant(string $tag): array
{
    $user = User::factory()->withTwoFactor()->create(['name' => "{$tag}-NAME", 'email' => strtolower($tag).'@example.com']);
    $user->categories()->createMany(Category::DEFAULTS);
    test()->actingAs($user);

    $vehicle = vehicleFor($user, "{$tag}-VEHICLE");
    test()->post(route('vehicles.service-intervals.store', $vehicle), ['name' => "{$tag}-INTERVAL", 'every_km' => 5000])->assertSessionHasNoErrors();
    test()->post(route('vehicles.fuel-entries.store', $vehicle), ['date' => '2026-03-14', 'odometer_km' => 10300, 'litres' => '12,5', 'amount' => '25,00', 'missed_previous' => '0', 'station' => "{$tag}-STATION"])->assertSessionHasNoErrors();
    test()->post(route('vehicles.maintenance-records.store', $vehicle), ['date' => '2026-03-15', 'odometer_km' => 10400, 'title' => "{$tag}-SERVICE", 'amount' => '10'])->assertSessionHasNoErrors();
    test()->post(route('vehicles.odometer-readings.store', $vehicle), ['date' => '2026-03-16', 'odometer_km' => 10500, 'notes' => "{$tag}-READING"])->assertSessionHasNoErrors();

    $category = $user->categories()->create(['name' => "{$tag}-CATEGORY"]);
    $expense = $user->expenses()->create(['category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'date' => '2026-03-17', 'amount_cents' => 1234, 'description' => "{$tag}-EXPENSE"]);
    test()->post(route('recurring.store'), ['description' => "{$tag}-RECURRING", 'category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'amount' => '5', 'interval' => 'yearly', 'start_date' => '2030-01-01', 'paid' => 'in_advance'])->assertSessionHasNoErrors();
    $document = $user->documents()->create(['title' => "{$tag}-DOCUMENT", 'vehicle_id' => $vehicle->id]);
    $grade = $user->fuelGrades()->create(['name' => "{$tag}-GRADE"]);
    $user->notify(new ItemDue('document', "{$tag}-NOTE", "{$tag}-NOTE expires", '/documents', null));
    $attachment = Attachment::query()->create([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicle->id,
        'object_key' => 'attachments/'.Str::uuid(), 'original_name' => "{$tag}-PHOTO.jpg", 'mime_type' => 'image/jpeg',
        'kind' => 'image', 'size_bytes' => 103, 'status' => 'ready',
    ]);

    return [
        'user' => $user,
        'vehicle' => $vehicle,
        'interval' => ServiceInterval::query()->where('vehicle_id', $vehicle->id)->sole(),
        'fuel' => FuelEntry::query()->where('vehicle_id', $vehicle->id)->sole(),
        'maintenance' => MaintenanceRecord::query()->where('vehicle_id', $vehicle->id)->sole(),
        'reading' => OdometerReading::query()->where('vehicle_id', $vehicle->id)->where('notes', "{$tag}-READING")->sole(),
        'category' => $category,
        'expense' => $expense,
        'recurring' => RecurringExpense::query()->where('user_id', $user->id)->sole(),
        'document' => $document,
        'grade' => $grade,
        'notification' => $user->notifications()->sole(),
        'attachment' => $attachment,
    ];
}

/**
 * Every route with an id in the URL: method, URL, and valid input for Bob's own data.
 *
 * @param  array<string, mixed>  $a  Alice
 * @param  array<string, mixed>  $b  Bob
 * @return array<string, array{string, string, array<string, mixed>}>
 */
function isolationCases(array $a, array $b): array
{
    $vehicle = ['name' => 'Mine', 'type' => 'car', 'fuel_type' => 'petrol', 'starting_odometer_km' => 1];
    $fillUp = ['date' => '2026-04-01', 'odometer_km' => 20000, 'litres' => '10', 'amount' => '20', 'missed_previous' => '0'];
    $service = ['date' => '2026-04-01', 'odometer_km' => 20000, 'title' => 'Mine', 'amount' => '1'];
    $reading = ['date' => '2026-04-01', 'odometer_km' => 20000];
    $expense = ['category_id' => $b['category']->id, 'vehicle_id' => $b['vehicle']->id, 'date' => '2026-04-01', 'amount' => '5'];
    $recurring = ['description' => 'Mine', 'category_id' => $b['category']->id, 'vehicle_id' => $b['vehicle']->id, 'amount' => '5', 'interval' => 'monthly', 'start_date' => '2030-01-01', 'paid' => 'in_advance'];

    return [
        'vehicles.show' => ['get', route('vehicles.show', $a['vehicle']), []],
        'vehicles.update' => ['put', route('vehicles.update', $a['vehicle']), $vehicle],
        'vehicles.destroy' => ['delete', route('vehicles.destroy', $a['vehicle']), []],
        'vehicles.archive.store' => ['post', route('vehicles.archive.store', $a['vehicle']), []],
        'vehicles.archive.destroy' => ['delete', route('vehicles.archive.destroy', $a['vehicle']), []],
        'vehicles.sale.store' => ['post', route('vehicles.sale.store', $a['vehicle']), ['sold_date' => '2026-04-01', 'odometer_km' => 20000]],
        'vehicles.sale.update' => ['put', route('vehicles.sale.update', $a['vehicle']), ['sold_date' => '2026-04-01', 'odometer_km' => 20000]],
        'vehicles.sale.destroy' => ['delete', route('vehicles.sale.destroy', $a['vehicle']), []],
        'vehicles.import.create' => ['get', route('vehicles.import.create', $a['vehicle']), []],
        'vehicles.import.store' => ['post', route('vehicles.import.store', $a['vehicle']), ['file' => UploadedFile::fake()->createWithContent('x.csv', "date,odometer,litres,total\n2026-04-01,20000,10,20\n"), 'confirm' => '1']],
        'vehicles.fuel-drafts.store' => ['post', route('vehicles.fuel-drafts.store', $a['vehicle']), []],
        'vehicles.fuel-entries.store' => ['post', route('vehicles.fuel-entries.store', $a['vehicle']), $fillUp],
        'vehicles.maintenance-records.store' => ['post', route('vehicles.maintenance-records.store', $a['vehicle']), $service],
        'vehicles.odometer-readings.store' => ['post', route('vehicles.odometer-readings.store', $a['vehicle']), $reading],
        'vehicles.service-intervals.store' => ['post', route('vehicles.service-intervals.store', $a['vehicle']), ['name' => 'Mine', 'every_km' => 1000]],
        'fuel-entries.update' => ['put', route('fuel-entries.update', $a['fuel']), $fillUp],
        'fuel-entries.destroy' => ['delete', route('fuel-entries.destroy', $a['fuel']), []],
        'maintenance-records.update' => ['put', route('maintenance-records.update', $a['maintenance']), $service],
        'maintenance-records.destroy' => ['delete', route('maintenance-records.destroy', $a['maintenance']), []],
        'odometer-readings.update' => ['put', route('odometer-readings.update', $a['reading']), $reading],
        'odometer-readings.destroy' => ['delete', route('odometer-readings.destroy', $a['reading']), []],
        'service-intervals.update' => ['put', route('service-intervals.update', $a['interval']), ['name' => 'Mine', 'every_km' => 1000]],
        'service-intervals.destroy' => ['delete', route('service-intervals.destroy', $a['interval']), []],
        'expenses.update' => ['put', route('expenses.update', $a['expense']), $expense],
        'expenses.destroy' => ['delete', route('expenses.destroy', $a['expense']), []],
        'recurring.update' => ['put', route('recurring.update', $a['recurring']), $recurring],
        'recurring.destroy' => ['delete', route('recurring.destroy', $a['recurring']), []],
        'categories.update' => ['put', route('categories.update', $a['category']), ['name' => 'Mine']],
        'categories.destroy' => ['delete', route('categories.destroy', $a['category']), []],
        'documents.update' => ['put', route('documents.update', $a['document']), ['title' => 'Mine', 'vehicle_id' => $b['vehicle']->id]],
        'documents.destroy' => ['delete', route('documents.destroy', $a['document']), []],
        'fuel-grades.update' => ['put', route('fuel-grades.update', $a['grade']), ['name' => 'Mine']],
        'fuel-grades.destroy' => ['delete', route('fuel-grades.destroy', $a['grade']), []],
        'notifications.read' => ['post', route('notifications.read', $a['notification']->id), []],
        'attachments.show' => ['get', route('attachments.show', $a['attachment']), []],
        'attachments.thumbnail' => ['get', route('attachments.thumbnail', $a['attachment']), []],
        'attachments.primary' => ['put', route('attachments.primary', $a['attachment']), []],
        'attachments.parts' => ['post', route('attachments.parts', $a['attachment']), ['numbers' => [1]]],
        'attachments.complete' => ['post', route('attachments.complete', $a['attachment']), ['parts' => [['number' => 1, 'etag' => 'x']]]],
        'attachments.destroy' => ['delete', route('attachments.destroy', $a['attachment']), []],
        'admin.users.show' => ['get', route('admin.users.show', $a['user']), []],
        'admin.users.destroy' => ['delete', route('admin.users.destroy', $a['user']), ['email' => $a['user']->email]],
        'admin.users.invitation.destroy' => ['delete', route('admin.users.invitation.destroy', $a['user']), []],
        'admin.users.suspend' => ['post', route('admin.users.suspend', $a['user']), ['reason' => 'x']],
        'admin.users.unsuspend' => ['delete', route('admin.users.unsuspend', $a['user']), []],
        'admin.users.quota' => ['patch', route('admin.users.quota', $a['user']), ['megabytes' => 1]],
        'admin.users.verification' => ['post', route('admin.users.verification', $a['user']), []],
        'admin.users.role' => ['patch', route('admin.users.role', $a['user']), ['role' => 'admin']],
    ];
}

/** Routes that have no id of their own to protect, or that take their ids in the body (see the next test). */
const ISOLATION_EXEMPT = [
    // Guests only, behind a signed link; covered in AdminTest.
    'invitation.show', 'invitation.store',

    'attachments.store', 'expenses.store', 'recurring.store', 'documents.store', 'categories.store', 'fuel-grades.store',
    'vehicles.store', 'notifications.read-all', 'user-password.update', 'profile.update', 'profile.destroy',
    'locale.update', 'notification-settings.update', 'notification-settings.test', 'password.confirm', 'password.confirmation',
];

beforeEach(function () {
    foreach (['s3', 's3_public'] as $disk) {
        config()->set("filesystems.disks.{$disk}.key", 'GKtest');
        config()->set("filesystems.disks.{$disk}.secret", 'secret');
    }

    $this->alice = tenant('ALICE');
    $this->bob = tenant('BOB');
    $this->actingAs($this->bob['user']);
});

/**
 * Rows in every user-owned table, to prove nothing was written, changed or removed.
 *
 * @return array<string, string>
 */
function fingerprint(): array
{
    $tables = ['vehicles', 'fuel_entries', 'maintenance_records', 'odometer_readings', 'service_intervals', 'expenses', 'recurring_expenses', 'categories', 'documents', 'fuel_grades', 'attachments', 'notifications', 'reminders', 'maintenance_record_service_interval'];

    return collect($tables)->filter(fn (string $table): bool => Schema::hasTable($table))
        ->mapWithKeys(fn (string $table): array => [$table => md5(DB::table($table)->orderBy(DB::raw('1'))->get()->toJson())])->all();
}

test('another user cannot reach, change or delete a record through its URL', function () {
    $before = fingerprint();
    $statuses = [];

    foreach (isolationCases($this->alice, $this->bob) as $name => [$method, $url, $input]) {
        $response = $this->{$method.'Json'}($url, $input);
        $statuses[$name] = $response->getStatusCode();
    }

    expect(array_filter($statuses, fn (int $status): bool => ! in_array($status, [403, 404], true)))->toBe([])
        ->and(fingerprint())->toBe($before);
});

test('every route with an id in its URL is covered by the isolation cases', function () {
    $covered = array_keys(isolationCases($this->alice, $this->bob));

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->getActionName(), 'App\\') && str_contains($route->uri(), '{') && $route->getName() !== null)
        ->map(fn ($route): string => (string) $route->getName())
        ->reject(fn (string $name): bool => in_array($name, ISOLATION_EXEMPT, true))
        ->values()->all();

    expect(array_values(array_diff($routes, $covered)))->toBe([]);
});

test('ids in the request body must belong to the user', function () {
    $before = fingerprint();
    $b = $this->bob;
    $a = $this->alice;
    $expense = ['date' => '2026-04-01', 'amount' => '5'];
    $recurring = ['description' => 'Mine', 'amount' => '5', 'interval' => 'monthly', 'start_date' => '2030-01-01', 'paid' => 'in_advance'];

    $this->post(route('expenses.store'), [...$expense, 'category_id' => $b['category']->id, 'vehicle_id' => $a['vehicle']->id])->assertSessionHasErrors('vehicle_id');
    $this->post(route('expenses.store'), [...$expense, 'category_id' => $a['category']->id, 'vehicle_id' => $b['vehicle']->id])->assertSessionHasErrors('category_id');
    $this->post(route('recurring.store'), [...$recurring, 'category_id' => $b['category']->id, 'vehicle_id' => $a['vehicle']->id])->assertSessionHasErrors('vehicle_id');
    $this->post(route('recurring.store'), [...$recurring, 'category_id' => $a['category']->id, 'vehicle_id' => $b['vehicle']->id])->assertSessionHasErrors('category_id');
    $this->post(route('documents.store'), ['title' => 'Mine', 'vehicle_id' => $a['vehicle']->id])->assertSessionHasErrors('vehicle_id');
    $this->put(route('expenses.update', $b['expense']), ['category_id' => $b['category']->id, 'vehicle_id' => $a['vehicle']->id, ...$expense])->assertSessionHasErrors('vehicle_id');
    $this->post(route('vehicles.fuel-entries.store', $b['vehicle']), ['date' => '2026-04-01', 'odometer_km' => 20000, 'litres' => '10', 'amount' => '20', 'missed_previous' => '0', 'fuel_grade_id' => $a['grade']->id])->assertSessionHasErrors('fuel_grade_id');
    $this->post(route('vehicles.maintenance-records.store', $b['vehicle']), ['date' => '2026-04-01', 'odometer_km' => 20000, 'title' => 'Mine', 'service_interval_ids' => [$a['interval']->id]])->assertSessionHasErrors('service_interval_ids.0');

    foreach (['vehicle', 'fuel_entry', 'maintenance_record', 'odometer_reading', 'expense', 'recurring_expense', 'document'] as $type) {
        $id = match ($type) {
            'vehicle' => $a['vehicle']->id,
            'fuel_entry' => $a['fuel']->id,
            'maintenance_record' => $a['maintenance']->id,
            'odometer_reading' => $a['reading']->id,
            'expense' => $a['expense']->id,
            'recurring_expense' => $a['recurring']->id,
            'document' => $a['document']->id,
        };

        $this->postJson(route('attachments.store'), ['attachable_type' => $type, 'attachable_id' => $id, 'name' => 'x.jpg', 'size' => 100, 'type' => 'image/jpeg'])->assertNotFound();
    }

    expect(fingerprint())->toBe($before);
});

test('pages list only the user\'s own records and never leak another user\'s data or secrets', function () {
    $own = [
        route('home'), route('vehicles.index'), route('vehicles.show', $this->bob['vehicle']), route('fill-up'), route('expenses.index'),
        route('recurring.index'), route('documents.index'), route('categories.index'), route('fuel-grades.index'),
        route('notifications.index'), route('notification-settings.edit'), route('profile.edit'),
    ];

    foreach ($own as $url) {
        $response = $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => '']);
        $content = $response->getContent();

        expect($response->getStatusCode())->toBeIn([200, 409], $url)
            ->and($content)->not->toContain('ALICE', $url);
    }

    $home = (string) $this->get(route('home'))->getContent();
    expect($home)->not->toContain('SECRET-HOOK')->not->toContain('two_factor_secret');
});

test('guests are sent to the login page by every authenticated route', function () {
    auth()->logout();
    $unprotected = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $name = $route->getName();

        if ($name === null || ! str_starts_with($route->getActionName(), 'App\\') || ! in_array('auth', $route->gatherMiddleware(), true)) {
            continue;
        }

        $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
        $method = strtolower($route->methods()[0] === 'HEAD' ? 'get' : $route->methods()[0]);
        $response = $this->{$method.'Json'}('/'.ltrim((string) $uri, '/'));

        if ($response->getStatusCode() !== 401) {
            $unprotected[] = "{$name}: {$response->getStatusCode()}";
        }
    }

    expect($unprotected)->toBe([]);
});
