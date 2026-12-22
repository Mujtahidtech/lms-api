<?php

declare(strict_types=1);

use App\Domain\Subscriptions\Http\Controllers\PlanController;
use App\Domain\Subscriptions\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('plans', [PlanController::class, 'index']);
Route::get('plans/{plan}', [PlanController::class, 'show']);

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::middleware('role:supervisor')->group(function (): void {
        Route::post('plans', [PlanController::class, 'store']);
        Route::put('plans/{plan}', [PlanController::class, 'update']);
        Route::delete('plans/{plan}', [PlanController::class, 'destroy']);

        Route::prefix('admin/subscriptions')->group(function (): void {
            Route::get('/', [SubscriptionController::class, 'adminIndex']);
            Route::post('/', [SubscriptionController::class, 'grant']);
            Route::post('{subscription}/activate', [SubscriptionController::class, 'activate']);
            Route::post('{subscription}/cancel', [SubscriptionController::class, 'cancel']);
            Route::put('{subscription}/custom-features', [SubscriptionController::class, 'customFeatures']);
        });
    });

    Route::get('subscriptions/current', [SubscriptionController::class, 'current']);
    Route::post('subscriptions/checkout', [SubscriptionController::class, 'checkout']);
});
