<?php

declare(strict_types=1);

use App\Domain\Academics\Http\Controllers\GuardianController;
use App\Domain\Academics\Http\Controllers\StudentController;
use App\Domain\Academics\Http\Controllers\StudentManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::get('students', [StudentManagementController::class, 'index']);
    Route::post('students', [StudentController::class, 'store']);
    Route::post('students/import/preview', [StudentManagementController::class, 'importPreview']);
    Route::post('students/import/confirm', [StudentManagementController::class, 'importConfirm']);
    Route::get('students/export', [StudentManagementController::class, 'export']);
    Route::get('students/{student}', [StudentManagementController::class, 'show']);
    Route::put('students/{student}', [StudentManagementController::class, 'update']);
    Route::delete('students/{student}', [StudentManagementController::class, 'destroy']);
    Route::post('students/{student}/reset-password', [StudentManagementController::class, 'resetPassword']);
    Route::get('guardians', [GuardianController::class, 'index']);
    Route::post('guardians', [GuardianController::class, 'store']);
    Route::delete('guardians/{guardian}', [GuardianController::class, 'destroy']);
    Route::delete('guardians/{guardian}/students/{student}', [GuardianController::class, 'detachStudent']);
});
