<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use Laravel\Sanctum\PersonalAccessToken;

final class LogoutAction
{
    public function execute(?string $bearerToken): void
    {
        if ($bearerToken !== null && $bearerToken !== '') {
            PersonalAccessToken::findToken($bearerToken)?->delete();
        }
    }
}
