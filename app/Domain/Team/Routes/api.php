<?php

declare(strict_types=1);

use App\Domain\Team\Http\Controllers\AssistantController;
use App\Domain\Team\Http\Controllers\GroupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::middleware('feature:has_assistants')->group(function (): void {
        Route::get('assistants', [AssistantController::class, 'index']);
        Route::post('assistants', [AssistantController::class, 'store']);
        Route::get('assistants/{assistant}', [AssistantController::class, 'show']);
        Route::put('assistants/{assistant}', [AssistantController::class, 'update']);
        Route::delete('assistants/{assistant}', [AssistantController::class, 'destroy']);
        Route::get('assistants/{assistant}/logs', [AssistantController::class, 'logs']);
    });

    Route::get('groups', [GroupController::class, 'index']);
    Route::post('groups', [GroupController::class, 'store']);
    Route::get('groups/{group}', [GroupController::class, 'show']);
    Route::put('groups/{group}', [GroupController::class, 'update']);
    Route::delete('groups/{group}', [GroupController::class, 'destroy']);
    Route::post('groups/{group}/members', [GroupController::class, 'addMembers']);
    Route::delete('groups/{group}/members', [GroupController::class, 'removeMembers']);
});
