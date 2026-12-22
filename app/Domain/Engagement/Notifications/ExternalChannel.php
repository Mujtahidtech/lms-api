<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Notifications;

use Illuminate\Support\Facades\Log;

/**
 * Placeholder for push / SMS / WhatsApp / email providers. Logs the outgoing message so the
 * flow can be tested end to end; plug a real provider in send() when one is chosen.
 */
final class ExternalChannel
{
    public function send(object $notifiable, LmsNotification $notification): void
    {
        $locale = $notifiable->locale ?? 'ar';

        foreach (array_diff($notification->channels, ['in_app']) as $channel) {
            Log::info('lms.notification.external', [
                'channel' => $channel,
                'to' => $notifiable->mobile ?? $notifiable->email ?? $notifiable->id,
                'type' => $notification->type,
                'title' => $notification->content["title_{$locale}"] ?? $notification->content['title_ar'],
                'body' => $notification->content["body_{$locale}"] ?? $notification->content['body_ar'],
            ]);
        }
    }
}
