<?php

declare(strict_types=1);

use App\Domain\Commerce\Http\Controllers\AccessCodeController;
use App\Domain\Commerce\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::post('access-codes/generate', [AccessCodeController::class, 'generate']);
    Route::get('access-codes', [AccessCodeController::class, 'index']);
    Route::get('access-codes/export', [AccessCodeController::class, 'export']);
    Route::post('access-codes/redeem', [AccessCodeController::class, 'redeem'])->middleware('throttle:10,1');
    Route::post('access-codes/{code}/disable', [AccessCodeController::class, 'disable']);
    Route::post('access-codes/{code}/enable', [AccessCodeController::class, 'enable']);
    Route::delete('access-codes/{code}', [AccessCodeController::class, 'destroy']);

    Route::get('enrollments', [BillingController::class, 'enrollmentsIndex']);
    Route::post('enrollments', [BillingController::class, 'enroll']);
    Route::post('enrollments/{enrollment}/cancel', [BillingController::class, 'cancel']);
    Route::post('enrollments/{enrollment}/activate', [BillingController::class, 'activate']);

    Route::get('courses/{course}/quote', [BillingController::class, 'quote']);
    Route::post('courses/{course}/purchase', [BillingController::class, 'purchase']);
    Route::post('payments/cash', [BillingController::class, 'cash']);
    Route::get('payments', [BillingController::class, 'payments']);
    Route::get('payments/{payment}', [BillingController::class, 'showPayment']);
    Route::post('payments/{payment}/void', [BillingController::class, 'voidPayment']);

    Route::get('wallet', [BillingController::class, 'wallet']);
    Route::post('wallet/adjust', [BillingController::class, 'adjustWallet']);
    Route::get('students/{student}/wallet', [BillingController::class, 'studentWallet']);
});
