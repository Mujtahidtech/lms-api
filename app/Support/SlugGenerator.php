<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

final class SlugGenerator
{
    /**
     * Generate a unique URL-safe slug from a person's name.
     */
    public static function uniqueUserSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'user-'.Str::lower(Str::random(6));
        }

        $candidate = $base;
        $suffix = 1;

        while (User::where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
