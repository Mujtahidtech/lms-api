<?php

declare(strict_types=1);

use App\Domain\Identity\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('mujtahid-admin/register', [AuthController::class, 'mujtahidAdminRegister'])
        ->middleware(['admin.secret', 'throttle:auth']);

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});
