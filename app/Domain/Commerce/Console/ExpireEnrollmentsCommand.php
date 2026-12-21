<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Console;

use App\Domain\Commerce\Models\Enrollment;
use Illuminate\Console\Command;

final class ExpireEnrollmentsCommand extends Command
{
    protected $signature = 'enrollments:expire';

    protected $description = 'Mark enrollments whose access period ended as expired.';

    public function handle(): int
    {
        $count = Enrollment::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $this->info("expired: {$count}");

        return self::SUCCESS;
    }
}
