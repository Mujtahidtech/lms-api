<?php

declare(strict_types=1);

namespace App\Domain\Access\Providers;

use App\Domain\Access\Services\RoleProvisioner;
use App\Domain\Identity\Contracts\RoleProvisionerContract;
use Illuminate\Support\ServiceProvider;

final class AccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoleProvisionerContract::class, RoleProvisioner::class);
    }
}
