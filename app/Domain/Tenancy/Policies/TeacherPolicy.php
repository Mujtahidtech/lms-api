<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;

final class TeacherPolicy
{
    public function viewStudents(User $actor, Teacher $teacher): bool
    {
        if ($actor->isSupervisor()) {
            return true;
        }

        if (! $actor->isActive()) {
            return false;
        }

        if ($actor->role === UserRole::Teacher) {
            return $teacher->user_id === $actor->id;
        }

        if ($actor->role === UserRole::Center) {
            return $teacher->center_id !== null
                && $actor->center?->id === $teacher->center_id;
        }

        return false;
    }
}
