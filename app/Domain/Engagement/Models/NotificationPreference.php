<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use HasUlids;

    public const CHANNELS = ['in_app', 'push', 'sms', 'whatsapp', 'email'];

    public const TYPES = ['absence', 'low_score', 'exam_result', 'assignment_graded', 'enrollment_expiring', 'subscription_expiring', 'new_message', 'live_session'];

    /** @var list<string> */
    protected $fillable = ['user_id', 'channel', 'type', 'enabled', 'low_score_threshold'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'low_score_threshold' => 'integer'];
    }
}
