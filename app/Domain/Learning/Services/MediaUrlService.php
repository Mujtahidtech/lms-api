<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Domain\Learning\Models\LessonAsset;
use App\Models\User;
use App\Support\FileStorage;

/**
 * Builds short-lived playback URLs. Files on R2 get a presigned R2 link (played straight from
 * Cloudflare, with range requests for seeking); files on the local disk go through a signed route.
 * Bunny / VdoCipher drivers can be added here later without changing callers.
 */
final class MediaUrlService
{
    /** @return array<string, mixed> */
    public function playback(LessonAsset $asset, User $viewer): array
    {
        $minutes = (int) config('lms.video.signed_url_minutes', 120);
        $expiresAt = now()->addMinutes($minutes);

        $url = match (true) {
            $asset->file_path !== null => FileStorage::link($asset->file_path, 'media.asset', ['asset' => $asset->id, 'viewer' => $viewer->id], $expiresAt, $asset->original_name, $asset->mime),
            default => $asset->external_url,
        };

        return [
            'asset_id' => $asset->id,
            'type' => $asset->type,
            'provider' => $asset->video_provider ?? ($asset->file_path ? 'local' : 'external'),
            'video_id' => $asset->video_id,
            'url' => $url,
            'expires_at' => $asset->file_path ? $expiresAt->toISOString() : null,
            'watermark' => [
                'text' => trim($viewer->name.' • '.($viewer->slug ?? $viewer->mobile ?? $viewer->id)),
                'user_id' => $viewer->id,
                'moving' => true,
            ],
        ];
    }
}
