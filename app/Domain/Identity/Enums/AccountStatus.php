<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

enum AccountStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
