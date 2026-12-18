<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class LoginAction
{
    /**
     * Authenticate a user by email, mobile, or slug and verify account status.
     *
     * @return array{user?: User, token?: string, error_code?: string, error_message?: string, status?: int}
     */
    public function execute(string $identifier, string $password): array
    {
        $normalized = trim($identifier);
        $user = User::query()
            ->where('email', strtolower($normalized))
            ->orWhere('mobile', $normalized)
            ->orWhere('slug', $normalized)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return [
                'error_code' => 'INVALID_CREDENTIALS',
                'error_message' => 'These credentials do not match our records.',
                'status' => 401,
            ];
        }

        if ($user->status === AccountStatus::Pending) {
            return [
                'error_code' => 'ACCOUNT_PENDING_APPROVAL',
                'error_message' => 'Your account is pending supervisor approval.',
                'status' => 403,
            ];
        }

        if ($user->status === AccountStatus::Rejected) {
            return [
                'error_code' => 'ACCOUNT_REJECTED',
                'error_message' => 'Your account registration was rejected.',
                'status' => 403,
            ];
        }

        if ($user->status !== AccountStatus::Active) {
            return [
                'error_code' => 'ACCOUNT_SUSPENDED',
                'error_message' => 'Your account is suspended.',
                'status' => 403,
            ];
        }

        $user->load(['center', 'teacher.center', 'student.center', 'student.teacher.user', 'guardian.students.user']);

        return [
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ];
    }
}
