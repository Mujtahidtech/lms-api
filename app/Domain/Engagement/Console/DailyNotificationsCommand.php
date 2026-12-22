<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Console;

use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Engagement\Services\Notifier;
use App\Domain\Subscriptions\Enums\SubscriptionStatus;
use App\Domain\Subscriptions\Models\Subscription;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use Illuminate\Console\Command;

final class DailyNotificationsCommand extends Command
{
    protected $signature = 'lms:daily-notifications';

    protected $description = 'Send "enrollment expiring" and "subscription expiring" notifications.';

    public function handle(Notifier $notifier): int
    {
        $days = (int) config('lms.subscription.expiring_notice_days', 3);
        $until = now()->addDays($days);
        $sent = 0;

        Enrollment::query()
            ->where('status', 'active')
            ->whereNull('expiring_notified_at')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), $until])
            ->with(['student.user', 'course'])
            ->each(function (Enrollment $e) use ($notifier, &$sent): void {
                if (! $e->student || ! $e->course) {
                    return;
                }
                $date = $e->expires_at->toDateString();
                $notifier->sendToStudentFamily($e->student, 'enrollment_expiring', [
                    'title_ar' => 'اشتراك الكورس قارب على الانتهاء',
                    'title_en' => 'Course access ending soon',
                    'body_ar' => "ينتهي اشتراك {$e->student->user?->name} في {$e->course->title_ar} يوم {$date}",
                    'body_en' => "{$e->student->user?->name}'s access to ".($e->course->title_en ?: $e->course->title_ar)." ends on {$date}",
                    'meta' => ['enrollment_id' => $e->id, 'course_id' => $e->course_id, 'expires_at' => $e->expires_at->toISOString()],
                ]);
                $e->update(['expiring_notified_at' => now()]);
                $sent++;
            });

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trialing->value])
            ->whereNull('expiring_notified_at')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [now(), $until])
            ->with('subscriber.user')
            ->each(function (Subscription $s) use ($notifier, &$sent): void {
                $subscriber = $s->subscriber;
                $owner = $subscriber instanceof Center || $subscriber instanceof Teacher ? $subscriber->user : null;
                if (! $owner) {
                    return;
                }
                $date = $s->ends_at->toDateString();
                $notifier->send($owner, 'subscription_expiring', [
                    'title_ar' => 'اشتراك المنصة قارب على الانتهاء',
                    'title_en' => 'Platform subscription ending soon',
                    'body_ar' => "ينتهي اشتراكك يوم {$date}. جدد الآن لتجنب الإيقاف.",
                    'body_en' => "Your subscription ends on {$date}. Renew now to avoid suspension.",
                    'meta' => ['subscription_id' => $s->id, 'ends_at' => $s->ends_at->toISOString()],
                ]);
                $s->update(['expiring_notified_at' => now()]);
                $sent++;
            });

        $this->info("notifications sent: {$sent}");

        return self::SUCCESS;
    }
}
