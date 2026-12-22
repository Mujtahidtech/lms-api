<?php

declare(strict_types=1);

namespace App\Domain\Team\Events;

use App\Domain\Team\Models\Group;
use Illuminate\Foundation\Events\Dispatchable;

final class GroupMembersChanged
{
    use Dispatchable;

    public function __construct(public readonly Group $group) {}
}
