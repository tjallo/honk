<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicles\Actions\LogFuelEntry;
use App\Modules\Vehicles\Actions\LogMaintenance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Invented data for screenshots and trying the app out. Never runs in production.
 */
final class DemoSeeder extends Seeder
{
    public const string EMAIL = 'demo@example.com';

    public const string PASSWORD = 'demo-password';

    public const string TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    public function run(LogFuelEntry $logFuel, LogMaintenance $logMaintenance): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo data is for development only.');
        }

        // db:seed unguards models; the actions rely on mass-assignment protection.
        Model::reguard();

        User::query()->where('email', self::EMAIL)->delete();

        $user = app(CreateNewUser::class)->create([
            'name' => 'Demo',
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'locale' => 'en',
            'terms' => '1',
        ]);
        $user->forceFill([
            'email_verified_at' => now(),
            'two_factor_secret' => encrypt(self::TOTP_SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode(['demo-code-one', 'demo-code-two'], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $car = $user->vehicles()->create([
            'name' => 'Family hatchback', 'type' => 'car', 'fuel_type' => 'petrol', 'license_plate' => 'AB-123-C',
            'make' => 'Example', 'model' => 'Hatch', 'year' => 2018, 'starting_odometer_km' => 60000, 'tank_litres' => 50,
        ]);
        $bike = $user->vehicles()->create([
            'name' => 'Weekend tourer', 'type' => 'motorcycle', 'fuel_type' => 'petrol', 'license_plate' => 'XY-98-ZZ',
            'make' => 'Example', 'model' => 'Tourer', 'year' => 2021, 'starting_odometer_km' => 8000, 'tank_litres' => 20,
        ]);

        foreach ([[$car, 800, 44.0, 1.85, 60000], [$bike, 450, 14.0, 1.9, 8000]] as [$vehicle, $step, $litres, $price, $odometer]) {
            foreach (range(12, 1) as $monthsAgo) {
                $odometer += $step + ($monthsAgo * 7 % 90);
                $logFuel->handle($vehicle, [
                    'date' => now()->subMonths($monthsAgo)->toDateString(), 'odometer_km' => $odometer,
                    'litres' => (string) round($litres + ($monthsAgo % 4), 2), 'amount_cents' => (int) round(($litres + ($monthsAgo % 4)) * $price * 100),
                    'is_full' => true, 'missed_previous' => false, 'fuel_grade_id' => null, 'station' => null, 'notes' => null,
                ]);
            }
        }

        $oil = $car->serviceIntervals()->create(['name' => 'Engine oil', 'every_km' => 10000, 'every_months' => 12]);
        $logMaintenance->handle($car, [
            'date' => now()->subMonths(11)->toDateString(), 'odometer_km' => 60900, 'title' => 'Oil change',
            'amount_cents' => 12900, 'by_previous_owner' => false, 'service_interval_ids' => [$oil->id], 'notes' => null,
        ]);

        $document = new Document;
        $document->forceFill(['user_id' => $user->id, 'vehicle_id' => $car->id, 'title' => 'Insurance policy', 'expires_on' => now()->addDays(10)->toDateString()])->save();
        $document->reminders()->create(['amount' => 2, 'unit' => 'weeks']);
    }
}
