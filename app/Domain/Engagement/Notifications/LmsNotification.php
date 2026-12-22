<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * One bilingual notification for every LMS event. "type" is stored in notifications.type
 * (absence, low_score, exam_result, ...). External channels go through ExternalChannel.
 */
final class LmsNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{title_ar: string, title_en: string, body_ar: string, body_en: string, meta?: array<string, mixed>}  $content
     * @param  list<string>  $channels  in_app | push | sms | whatsapp | email
     */
    public function __construct(
        public readonly string $type,
        public readonly array $content,
        public readonly array $channels,
    ) {}

    /** @return list<string|class-string> */
    public function via(object $notifiable): array
    {
        $via = in_array('in_app', $this->channels, true) ? ['database'] : [];
        if (array_diff($this->channels, ['in_app']) !== []) {
            $via[] = ExternalChannel::class;
        }

        return $via;
    }

    public function databaseType(object $notifiable): string
    {
        return $this->type;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title_ar' => $this->content['title_ar'],
            'title_en' => $this->content['title_en'],
            'body_ar' => $this->content['body_ar'],
            'body_en' => $this->content['body_en'],
            'meta' => $this->content['meta'] ?? [],
            'channels' => $this->channels,
        ];
    }
}
