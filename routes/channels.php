<?php

declare(strict_types=1);

use App\Domain\Chat\Models\Conversation;
use App\Domain\Chat\Services\ChatService;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversationId}', function (User $user, string $conversationId): bool {
    $conversation = Conversation::query()->find($conversationId);

    return $conversation !== null && app(ChatService::class)->canAccess($user, $conversation);
});

Broadcast::channel('user.{userId}', fn (User $user, string $userId): bool => $user->id === $userId);
