<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Models\Center;
use App\Models\User;

final class CenterPolicy
{
    public function view(User $actor, Center $center): bool
    {
        if ($actor->isSupervisor()) {
            return true;
        }

        return $actor->role === UserRole::Center
            && $actor->isActive()
            && $center->user_id === $actor->id;
    }

    public function manageTeachers(User $actor, Center $center): bool
    {
        return $this->view($actor, $center);
    }
}
