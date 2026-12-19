<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Only the public pages: that is what search engines see.
        Inertia::disableSsr(fn (): bool => ! config()->boolean('inertia.ssr.enabled') || ! request()->routeIs('welcome', 'privacy', 'terms'));
        $this->configureDefaults();

        RateLimiter::for('uploads', function (Request $request): Limit {
            $user = $request->user();

            return Limit::perHour(config()->integer('honk.limits.uploads_per_hour'))->by($user instanceof User ? (string) $user->id : (string) $request->ip());
        });

        // Per account, on actions that change the account or cost something.
        RateLimiter::for('account', fn (Request $request): Limit => Limit::perMinute(10)->by(self::accountKey($request)));
        RateLimiter::for('mail', fn (Request $request): Limit => Limit::perHour(5)->by(self::accountKey($request)));

        // One generous limit for everything a browser does; tighter ones sit on the sensitive routes.
        RateLimiter::for('web', function (Request $request): Limit {
            $user = $request->user();

            return Limit::perMinute(config()->integer('honk.limits.requests_per_minute'))->by($user instanceof User ? 'user:'.$user->id : 'ip:'.$request->ip());
        });

        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        // What attachments can belong to, stored by these names rather than class names.
        Relation::morphMap([
            'vehicle' => Vehicle::class,
            'fuel_entry' => FuelEntry::class,
            'maintenance_record' => MaintenanceRecord::class,
            'odometer_reading' => OdometerReading::class,
            'expense' => Expense::class,
            'recurring_expense' => RecurringExpense::class,
            'document' => Document::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    private static function accountKey(Request $request): string
    {
        $user = $request->user();

        return $user instanceof User ? 'user:'.$user->id : 'ip:'.$request->ip();
    }
}
