<?php

declare(strict_types=1);

use App\Http\Controllers\SwitchController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', fn () => ApiResponse::success([
        'status' => 'ok',
        'service' => 'lms-api-v2',
    ]));

    require app_path('Domain/Identity/Routes/api.php');
    require app_path('Domain/Tenancy/Routes/api.php');
    require app_path('Domain/Academics/Routes/api.php');
    require app_path('Domain/Subscriptions/Routes/api.php');
    require app_path('Domain/Team/Routes/api.php');
    require app_path('Domain/Learning/Routes/api.php');
    require app_path('Domain/Commerce/Routes/api.php');
    require app_path('Domain/Assessments/Routes/api.php');
    require app_path('Domain/Engagement/Routes/api.php');
    require app_path('Domain/Chat/Routes/api.php');

    // Turn anything that can be paused on or off without deleting it.
    Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
        Route::post('{type}/{id}/enable', [SwitchController::class, 'enable'])->whereIn('type', array_keys(SwitchController::TYPES));
        Route::post('{type}/{id}/disable', [SwitchController::class, 'disable'])->whereIn('type', array_keys(SwitchController::TYPES));
    });
});
