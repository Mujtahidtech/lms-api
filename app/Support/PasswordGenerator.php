<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class PasswordGenerator
{
    /**
     * Generate a readable, unambiguous alphanumeric password for dashboard-created accounts.
     */
    public static function generate(int $length = 10): string
    {
        return Str::password($length, letters: true, numbers: true, symbols: false);
    }
}
