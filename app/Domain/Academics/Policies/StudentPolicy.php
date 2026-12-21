<?php

declare(strict_types=1);

namespace App\Domain\Academics\Policies;

use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;
use App\Support\Access;

final class StudentPolicy
{
    public function create(User $actor): bool
    {
        if ($actor->isSupervisor()) {
            return true;
        }

        if ($actor->role === UserRole::Assistant) {
            return $actor->isActive() && Access::hasPermission($actor, 'students.manage');
        }

        return $actor->isActive()
            && in_array($actor->role, [UserRole::Center, UserRole::Teacher], true);
    }

    public function view(User $actor, Student $student): bool
    {
        if ($actor->isSupervisor()) {
            return true;
        }

        if (! $actor->isActive()) {
            return false;
        }

        if ($actor->role === UserRole::Assistant) {
            return Access::canManageModel($actor, $student);
        }

        if ($actor->role === UserRole::Center) {
            return $student->center_id !== null && $actor->center?->id === $student->center_id;
        }

        if ($actor->role === UserRole::Teacher) {
            return $student->teacher_id !== null && $actor->teacher?->id === $student->teacher_id;
        }

        if ($actor->role === UserRole::Student) {
            return $student->user_id === $actor->id;
        }

        if ($actor->role === UserRole::Guardian) {
            return $actor->guardian?->students()->where('students.id', $student->id)->exists() ?? false;
        }

        return false;
    }
}
