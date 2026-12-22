<?php

declare(strict_types=1);

namespace App\Domain\Chat\Live;

use App\Domain\Chat\Models\LiveSession;
use App\Models\User;
use Illuminate\Support\Str;

/** Free Jitsi rooms. Swap for Zoom / Agora / LiveKit by binding another LiveProvider. */
final class JitsiProvider implements LiveProvider
{
    public function name(): string
    {
        return 'jitsi';
    }

    public function createRoom(LiveSession $session): string
    {
        return 'mujtahid-'.Str::lower((string) Str::ulid()).'-'.Str::lower(Str::random(6));
    }

    public function joinInfo(LiveSession $session, User $user, bool $moderator): array
    {
        $base = rtrim((string) config('lms.live.jitsi_base_url'), '/');
        $config = http_build_query([
            'userInfo.displayName' => '"'.$user->name.'"',
            'config.prejoinPageEnabled' => 'false',
            'config.startWithVideoMuted' => $moderator ? 'false' : 'true',
            'config.startWithAudioMuted' => $moderator ? 'false' : 'true',
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'url' => "{$base}/{$session->room_id}#{$config}",
            'token' => null,
            'room' => $session->room_id,
            'provider' => $this->name(),
        ];
    }
}
