<?php

declare(strict_types=1);

use App\Domain\Engagement\Http\Controllers\AttendanceController;
use App\Domain\Engagement\Http\Controllers\GuardianDashboardController;
use App\Domain\Engagement\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::get('attendance', [AttendanceController::class, 'index']);
    Route::post('attendance', [AttendanceController::class, 'store']);
    Route::get('attendance/export', [AttendanceController::class, 'export']);
    Route::put('attendance/{record}', [AttendanceController::class, 'update']);
    Route::delete('attendance/{record}', [AttendanceController::class, 'destroy']);

    Route::prefix('guardian')->group(function (): void {
        Route::get('dashboard', [GuardianDashboardController::class, 'dashboard']);
        Route::get('children/{student}/progress', [GuardianDashboardController::class, 'progress']);
        Route::get('children/{student}/exams', [GuardianDashboardController::class, 'exams']);
        Route::get('children/{student}/attendance', [GuardianDashboardController::class, 'attendance']);
        Route::get('children/{student}/payments', [GuardianDashboardController::class, 'payments']);
    });

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('notifications/preferences', [NotificationController::class, 'preferences']);
    Route::put('notifications/preferences', [NotificationController::class, 'updatePreferences']);
    Route::post('notifications/push-tokens', [NotificationController::class, 'registerPushToken']);
    Route::delete('notifications/push-tokens', [NotificationController::class, 'removePushToken']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'read']);
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);
});
