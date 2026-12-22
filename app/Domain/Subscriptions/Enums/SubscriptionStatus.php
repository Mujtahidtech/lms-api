<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Enums;

enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    /** @return list<string> */
    public static function usable(): array
    {
        return [self::Trialing->value, self::Active->value, self::PastDue->value];
    }
}
