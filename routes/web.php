<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Modules\Documents\Http\Controllers\DocumentController;
use App\Modules\Ledger\Http\Controllers\CategoryController;
use App\Modules\Ledger\Http\Controllers\ExpenseController;
use App\Modules\Ledger\Http\Controllers\RecurringExpenseController;
use App\Modules\Reminders\Http\Controllers\NotificationController;
use App\Modules\Vehicles\Http\Controllers\AttachmentController;
use App\Modules\Vehicles\Http\Controllers\FuelDraftController;
use App\Modules\Vehicles\Http\Controllers\FuelEntryController;
use App\Modules\Vehicles\Http\Controllers\FuelImportController;
use App\Modules\Vehicles\Http\Controllers\MaintenanceRecordController;
use App\Modules\Vehicles\Http\Controllers\OdometerReadingController;
use App\Modules\Vehicles\Http\Controllers\ServiceIntervalController;
use App\Modules\Vehicles\Http\Controllers\VehicleArchiveController;
use App\Modules\Vehicles\Http\Controllers\VehicleController;
use App\Modules\Vehicles\Http\Controllers\VehicleSaleController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->middleware('throttle:30,1')->name('health');
Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('terms', [LegalController::class, 'terms'])->name('terms');
Route::get('/', LandingController::class)->name('welcome');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::post('language', [LanguageController::class, 'update'])->middleware('throttle:30,1')->name('language.update');

Route::middleware(['guest', 'signed', 'throttle:30,1'])->group(function () {
    Route::get('invitation/{user}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitation/{user}', [InvitationController::class, 'store'])->name('invitation.store');
});

Route::middleware(['auth', 'verified', EnsureTwoFactorEnabled::class])->group(function () {
    Route::get('home', HomeController::class)->name('home');

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('recurring', RecurringExpenseController::class)
        ->parameters(['recurring' => 'recurringExpense'])
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('vehicles', VehicleController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::post('vehicles/{vehicle}/archive', [VehicleArchiveController::class, 'store'])->name('vehicles.archive.store');
    Route::delete('vehicles/{vehicle}/archive', [VehicleArchiveController::class, 'destroy'])->name('vehicles.archive.destroy');
    Route::post('vehicles/{vehicle}/sale', [VehicleSaleController::class, 'store'])->name('vehicles.sale.store');
    Route::put('vehicles/{vehicle}/sale', [VehicleSaleController::class, 'update'])->name('vehicles.sale.update');
    Route::delete('vehicles/{vehicle}/sale', [VehicleSaleController::class, 'destroy'])->name('vehicles.sale.destroy');
    Route::get('fill-up', [FuelEntryController::class, 'create'])->name('fill-up');
    Route::post('vehicles/{vehicle}/fuel-drafts', [FuelDraftController::class, 'store'])->name('vehicles.fuel-drafts.store');
    Route::get('vehicles/{vehicle}/import', [FuelImportController::class, 'create'])->name('vehicles.import.create');
    Route::post('vehicles/{vehicle}/import', [FuelImportController::class, 'store'])->middleware('throttle:30,1')->name('vehicles.import.store');
    Route::resource('vehicles.fuel-entries', FuelEntryController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);
    Route::resource('vehicles.maintenance-records', MaintenanceRecordController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::resource('documents', DocumentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('vehicles.service-intervals', ServiceIntervalController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);
    Route::resource('vehicles.odometer-readings', OdometerReadingController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);

    Route::post('attachments', [AttachmentController::class, 'store'])->middleware('throttle:uploads')->name('attachments.store');
    Route::resource('attachments', AttachmentController::class)->only(['show', 'destroy']);
    Route::get('attachments/{attachment}/thumbnail', [AttachmentController::class, 'thumbnail'])->name('attachments.thumbnail');
    Route::put('attachments/{attachment}/primary', [AttachmentController::class, 'primary'])->name('attachments.primary');
    Route::post('attachments/{attachment}/parts', [AttachmentController::class, 'parts'])->name('attachments.parts');
    Route::post('attachments/{attachment}/complete', [AttachmentController::class, 'complete'])->name('attachments.complete');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

// Unknown addresses only get the user's language if they pass through the web middleware.
Route::fallback(fn () => abort(404));
