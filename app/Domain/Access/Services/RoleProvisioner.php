<?php

declare(strict_types=1);

namespace App\Domain\Access\Services;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RoleProvisioner implements RoleProvisionerContract
{
    /** @var list<string> */
    public const PERMISSIONS = [
        'users.view-all',
        'accounts.review',
        'centers.manage-teachers',
        'students.create',
        'students.view',
        'guardians.create',
        'teachers.view-independent',
    ];

    /** @var array<string, list<string>> */
    public const ROLE_PERMISSIONS = [
        UserRole::Supervisor->value => self::PERMISSIONS,
        UserRole::Center->value => [
            'centers.manage-teachers',
            'students.create',
            'students.view',
            'guardians.create',
        ],
        UserRole::Teacher->value => [
            'students.create',
            'students.view',
            'guardians.create',
        ],
        UserRole::Assistant->value => [],
        UserRole::Student->value => [],
        UserRole::Guardian->value => [],
    ];

    public function __construct(private readonly PermissionRegistrar $registrar) {}

    public function ensureRolesExist(): void
    {
        if (Role::query()->whereIn('name', array_keys(self::ROLE_PERMISSIONS))->count() === count(self::ROLE_PERMISSIONS)
            && Permission::query()->whereIn('name', self::PERMISSIONS)->count() === count(self::PERMISSIONS)) {
            return;
        }

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $this->registrar->forgetCachedPermissions();
    }

    public function assignRole(User $user, UserRole $role): void
    {
        $this->ensureRolesExist();
        $user->syncRoles([$role->value]);
    }
}
