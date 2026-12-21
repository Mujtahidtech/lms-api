<?php

declare(strict_types=1);

use App\Domain\Identity\Http\Controllers\AuthController;
use App\Domain\Identity\Http\Controllers\DeviceController;
use App\Domain\Tenancy\Http\Controllers\OnboardingController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('mujtahid-admin/register', [AuthController::class, 'mujtahidAdminRegister'])
        ->middleware(['admin.secret', 'throttle:auth']);

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'updateProfile'])->middleware('account.active');
        Route::get('devices', [DeviceController::class, 'index']);
        Route::patch('devices/{device}', [DeviceController::class, 'update'])->middleware('account.active');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->middleware('account.active');
    });
});

Route::prefix('onboarding')->middleware('auth:sanctum')->group(function (): void {
    Route::put('center', [OnboardingController::class, 'center']);
    Route::put('teacher', [OnboardingController::class, 'teacher']);
});
