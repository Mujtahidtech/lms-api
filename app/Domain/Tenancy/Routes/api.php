<?php

declare(strict_types=1);

use App\Domain\Tenancy\Http\Controllers\AdminAccountsController;
use App\Domain\Tenancy\Http\Controllers\CenterAuthController;
use App\Domain\Tenancy\Http\Controllers\CenterManagementController;
use App\Domain\Tenancy\Http\Controllers\TeacherAuthController;
use App\Domain\Tenancy\Http\Controllers\TeacherDirectoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
    Route::post('center/register', [CenterAuthController::class, 'register']);
    Route::post('teacher/register', [TeacherAuthController::class, 'register']);
});

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    // Supervisor-only directory & approvals
    Route::middleware('role:supervisor')->group(function (): void {
        Route::get('users', [AdminAccountsController::class, 'users']);
        Route::get('teachers/independent', [TeacherDirectoryController::class, 'independent']);
        Route::get('teachers/centers', [TeacherDirectoryController::class, 'centerTeachers']);

        Route::prefix('admin')->group(function (): void {
            Route::get('pending-accounts', [AdminAccountsController::class, 'pending']);
            Route::post('accounts/{user}/approve', [AdminAccountsController::class, 'approve']);
            Route::post('accounts/{user}/reject', [AdminAccountsController::class, 'reject']);
            Route::post('accounts/{user}/suspend', [AdminAccountsController::class, 'suspend']);
            Route::post('accounts/{user}/activate', [AdminAccountsController::class, 'activate']);
            Route::delete('accounts/{user}', [AdminAccountsController::class, 'destroy']);
            Route::post('accounts/{user}/restore', [AdminAccountsController::class, 'restore'])->withTrashed();
        });
    });

    // Center teachers & students (Supervisor or owning Center)
    Route::prefix('centers/{center}')->group(function (): void {
        Route::post('teachers', [CenterManagementController::class, 'storeTeacher']);
        Route::get('teachers', [CenterManagementController::class, 'teachers']);
        Route::get('students', [CenterManagementController::class, 'students']);
        Route::put('teachers/{teacher}', [CenterManagementController::class, 'updateTeacher']);
        Route::delete('teachers/{teacher}', [CenterManagementController::class, 'destroyTeacher']);
    });

    // Teacher's students (Supervisor, owning Center, or the Teacher themselves)
    Route::get('teachers/{teacher}/students', [TeacherDirectoryController::class, 'students']);
});
