<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Profiles (center, teacher, student, guardian, assistant) disappear from every query
 * while their login account is soft-deleted, and come back when it is restored.
 */
trait HidesWhenUserDeleted
{
    public static function bootHidesWhenUserDeleted(): void
    {
        static::addGlobalScope('user_not_deleted', function (Builder $query): void {
            $query->whereHas('user');
        });
    }
}
