<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Thin wrapper over spatie/activitylog. Assistant logs are read back by causer. */
final class Audit
{
    /** @param  array<string, mixed>  $properties */
    public static function log(User $actor, string $event, ?Model $subject = null, array $properties = [], string $log = 'lms'): void
    {
        $activity = activity($log)->causedBy($actor)->event($event)->withProperties($properties);
        if ($subject !== null) {
            $activity->performedOn($subject);
        }
        $activity->log($event);
    }
}
