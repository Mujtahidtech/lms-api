<?php

declare(strict_types=1);

use App\Domain\Access\Providers\AccessServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AccessServiceProvider::class,
];
