<?php

declare(strict_types=1);

namespace App\Domain\Chat\Live;

use App\Domain\Chat\Models\LiveSession;
use App\Models\User;

interface LiveProvider
{
    public function name(): string;

    public function createRoom(LiveSession $session): string;

    /** @return array{url: string, token: ?string, room: string, provider: string} */
    public function joinInfo(LiveSession $session, User $user, bool $moderator): array;
}
