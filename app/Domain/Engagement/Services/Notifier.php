<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Engagement\Models\NotificationPreference;
use App\Domain\Engagement\Notifications\LmsNotification;
use App\Models\User;

final class Notifier
{
    /**
     * @param  array{title_ar: string, title_en: string, body_ar: string, body_en: string, meta?: array<string, mixed>}  $content
     */
    public function send(User $user, string $type, array $content): void
    {
        $channels = $this->channelsFor($user, $type);
        if ($channels !== []) {
            $user->notify(new LmsNotification($type, $content, $channels));
        }
    }

    /** Student and all linked guardians. */
    public function sendToStudentFamily(Student $student, string $type, array $content, bool $includeStudent = true): void
    {
        if ($includeStudent && $student->user) {
            $this->send($student->user, $type, $content);
        }

        foreach ($student->guardians()->with('user')->get() as $guardian) {
            if ($guardian->user) {
                $this->send($guardian->user, $type, $content);
            }
        }
    }

    /** @return list<string> */
    public function channelsFor(User $user, string $type): array
    {
        $prefs = NotificationPreference::query()->where('user_id', $user->id)->where('type', $type)->get()->keyBy('channel');

        $channels = [];
        foreach (NotificationPreference::CHANNELS as $channel) {
            $pref = $prefs->get($channel);
            // in_app is on by default; external channels are opt-in.
            $enabled = $pref ? $pref->enabled : $channel === 'in_app';
            if ($enabled) {
                $channels[] = $channel;
            }
        }

        return $channels;
    }

    public function lowScoreThreshold(User $user): int
    {
        return (int) (NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('type', 'low_score')
            ->whereNotNull('low_score_threshold')
            ->value('low_score_threshold') ?? config('lms.notifications.default_low_score_threshold', 50));
    }
}
