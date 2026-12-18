<?php

declare(strict_types=1);

namespace App\Domain\Access\Database\Seeders;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use Illuminate\Database\Seeder;

final class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(RoleProvisionerContract::class)->ensureRolesExist();
    }
}
