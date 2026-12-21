<?php

declare(strict_types=1);

use App\Domain\Chat\Http\Controllers\ConversationController;
use App\Domain\Chat\Http\Controllers\LiveSessionController;
use Illuminate\Support\Facades\Route;

Route::get('media/chat/{attachment}', [ConversationController::class, 'attachment'])
    ->middleware('signed')
    ->name('media.chat');

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::prefix('chat')->group(function (): void {
        Route::get('conversations', [ConversationController::class, 'index']);
        Route::post('conversations/direct', [ConversationController::class, 'direct']);
        Route::get('groups/{group}/conversation', [ConversationController::class, 'forGroup']);
        Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
        Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
        Route::post('conversations/{conversation}/messages', [ConversationController::class, 'send'])->middleware('throttle:60,1');
        Route::post('conversations/{conversation}/read', [ConversationController::class, 'read']);
        Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);
        Route::post('conversations/{conversation}/participants/{user}/mute', [ConversationController::class, 'mute']);
        Route::patch('messages/{message}', [ConversationController::class, 'updateMessage']);
        Route::delete('messages/{message}', [ConversationController::class, 'deleteMessage']);
        Route::get('unread-count', [ConversationController::class, 'unreadCount']);
    });

    Route::prefix('live')->group(function (): void {
        Route::get('sessions', [LiveSessionController::class, 'index']);
        Route::post('sessions', [LiveSessionController::class, 'store'])->middleware('feature:has_live');
        Route::get('sessions/{session}', [LiveSessionController::class, 'show']);
        Route::put('sessions/{session}', [LiveSessionController::class, 'update']);
        Route::delete('sessions/{session}', [LiveSessionController::class, 'destroy']);
        Route::post('sessions/{session}/start', [LiveSessionController::class, 'start'])->middleware('feature:has_live');
        Route::post('sessions/{session}/end', [LiveSessionController::class, 'end']);
        Route::post('sessions/{session}/join', [LiveSessionController::class, 'join']);
        Route::post('sessions/{session}/leave', [LiveSessionController::class, 'leave']);
        Route::get('sessions/{session}/attendees', [LiveSessionController::class, 'attendees']);
    });
});
