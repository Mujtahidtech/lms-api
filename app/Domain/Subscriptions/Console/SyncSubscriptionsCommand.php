<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Console;

use App\Domain\Subscriptions\Services\SubscriptionService;
use Illuminate\Console\Command;

final class SyncSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:sync';

    protected $description = 'Move expired subscriptions to past_due (grace) and then to suspended.';

    public function handle(SubscriptionService $service): int
    {
        $result = $service->sync();
        $this->info("past_due: {$result['past_due']}, suspended: {$result['suspended']}");

        return self::SUCCESS;
    }
}
