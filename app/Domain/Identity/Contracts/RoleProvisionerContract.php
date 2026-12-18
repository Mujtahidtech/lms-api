<?php

declare(strict_types=1);

namespace App\Domain\Identity\Contracts;

use App\Domain\Identity\Enums\UserRole;
use App\Models\User;

interface RoleProvisionerContract
{
    public function ensureRolesExist(): void;

    public function assignRole(User $user, UserRole $role): void;
}
