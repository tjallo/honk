<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\ExportController;
use App\Http\Controllers\Settings\LocaleController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\RegionController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\StorageController;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Modules\Reminders\Http\Controllers\NotificationSettingsController;
use App\Modules\Vehicles\Http\Controllers\FuelGradeController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureTwoFactorEnabled::class])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->middleware('throttle:account')->name('profile.update');
});

Route::middleware(['auth', 'verified', EnsureTwoFactorEnabled::class])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->middleware('throttle:account')->name('profile.destroy');
    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
    Route::get('settings/region', [RegionController::class, 'edit'])->name('region.edit');
    Route::patch('settings/region', [RegionController::class, 'update'])->name('region.update');
    Route::patch('settings/locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::get('settings/export', [ExportController::class, 'edit'])->middleware(RequirePassword::class)->name('export.edit');
    Route::get('settings/export/download', [ExportController::class, 'download'])
        ->middleware(RequirePassword::class)->name('export.download');

    Route::get('settings/storage', [StorageController::class, 'edit'])->name('storage.edit');

    Route::get('settings/notifications', [NotificationSettingsController::class, 'edit'])->name('notification-settings.edit');
    Route::patch('settings/notifications', [NotificationSettingsController::class, 'update'])->name('notification-settings.update');
    Route::post('settings/notifications/test', [NotificationSettingsController::class, 'test'])->middleware('throttle:mail')->name('notification-settings.test');

    Route::resource('settings/fuel-grades', FuelGradeController::class)
        ->parameters(['fuel-grades' => 'fuelGrade'])
        ->names('fuel-grades')
        ->only(['index', 'store', 'update', 'destroy']);
});

// Reachable without 2FA: this is where a user without 2FA is sent to set it up.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:account')
        ->name('user-password.update');
});
