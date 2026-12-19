<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureAdmin::class, EnsureTwoFactorEnabled::class])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('activity', ActivityController::class)->name('activity');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users/invite', [UserController::class, 'invite'])->middleware('throttle:30,1')->name('users.invite');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::delete('users/{user}/invitation', [UserController::class, 'revokeInvitation'])->name('users.invitation.destroy');
        Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
        Route::delete('users/{user}/suspend', [UserController::class, 'unsuspend'])->name('users.unsuspend');
        Route::patch('users/{user}/quota', [UserController::class, 'quota'])->name('users.quota');
        Route::post('users/{user}/verification', [UserController::class, 'verification'])->name('users.verification');
        Route::patch('users/{user}/role', [UserController::class, 'role'])->name('users.role');
    });
