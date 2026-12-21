<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

enum UserRole: string
{
    case Supervisor = 'supervisor';
    case Center = 'center';
    case Teacher = 'teacher';
    case Assistant = 'assistant';
    case Student = 'student';
    case Guardian = 'guardian';

    /**
     * Roles visible in public/directory user listings (all non-supervisor roles).
     *
     * @return list<string>
     */
    public static function directoryValues(): array
    {
        return [
            self::Center->value,
            self::Teacher->value,
            self::Assistant->value,
            self::Student->value,
            self::Guardian->value,
        ];
    }
}
