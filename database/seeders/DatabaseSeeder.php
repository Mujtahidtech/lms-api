<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
