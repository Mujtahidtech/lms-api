<?php

declare(strict_types=1);

namespace App\Domain\Academics\Policies;

use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;

final class GuardianPolicy
{
    public function createForStudent(User $actor, Student $student): bool
    {
        if ($actor->isSupervisor()) {
            return true;
        }

        if (! $actor->isActive()) {
            return false;
        }

        if ($actor->role === UserRole::Center) {
            return $student->center_id !== null && $actor->center?->id === $student->center_id;
        }

        if ($actor->role === UserRole::Teacher) {
            return $student->teacher_id !== null && $actor->teacher?->id === $student->teacher_id;
        }

        return false;
    }
}
