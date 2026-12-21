<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Models\UserDevice;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class LoginAction
{
    /**
     * Authenticate a user by email, mobile, or slug and verify account status.
     *
     * @return array{user?: User, token?: string, error_code?: string, error_message?: string, status?: int}
     */
    public function execute(string $identifier, string $password, ?string $deviceId = null, ?string $deviceName = null, ?string $ip = null): array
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

        // Pending accounts may log in with view-only access (see EnsureAccountIsActive) until a supervisor approves them.
        if ($user->status === AccountStatus::Rejected) {
            return [
                'error_code' => 'ACCOUNT_REJECTED',
                'error_message' => 'Your account registration was rejected.',
                'status' => 403,
            ];
        }

        if ($user->status === AccountStatus::Suspended) {
            return [
                'error_code' => 'ACCOUNT_SUSPENDED',
                'error_message' => 'Your account is suspended.',
                'status' => 403,
            ];
        }

        $device = null;
        if ($user->role === UserRole::Student) {
            $deviceCheck = $this->registerStudentDevice($user, $deviceId, $deviceName, $ip);
            if (isset($deviceCheck['error_code'])) {
                return $deviceCheck;
            }
            $device = $deviceCheck['device'];
        } elseif ($deviceId !== null && $deviceId !== '') {
            $device = UserDevice::query()->updateOrCreate(
                ['user_id' => $user->id, 'device_id' => $deviceId],
                ['device_name' => $deviceName, 'ip_address' => $ip, 'last_used_at' => now()],
            );
        }

        $user->load(['center', 'teacher.center', 'student.center', 'student.teacher.user', 'guardian.students.user', 'assistant']);

        return [
            'user' => $user,
            'token' => $user->createToken($device ? 'device:'.$device->id : 'api')->plainTextToken,
        ];
    }

    /**
     * Enforce the owner's student_device_limit. Unknown devices beyond the limit are refused.
     *
     * @return array{device?: UserDevice, error_code?: string, error_message?: string, status?: int}
     */
    private function registerStudentDevice(User $user, ?string $deviceId, ?string $deviceName, ?string $ip): array
    {
        $deviceId = $deviceId !== null && $deviceId !== '' ? $deviceId : 'ua-'.sha1((string) request()->userAgent());
        $existing = UserDevice::query()->where('user_id', $user->id)->where('device_id', $deviceId)->first();

        if ($existing?->is_blocked) {
            return [
                'error_code' => 'DEVICE_BLOCKED',
                'error_message' => 'This device is blocked for your account.',
                'status' => 403,
            ];
        }

        if (! $existing) {
            $student = $user->student;
            $limit = 1;
            if ($student?->center_id) {
                $limit = (int) (Center::query()->whereKey($student->center_id)->value('student_device_limit') ?? 1);
            } elseif ($student?->teacher_id) {
                $limit = (int) (Teacher::query()->whereKey($student->teacher_id)->value('student_device_limit') ?? 1);
            }

            $activeCount = UserDevice::query()->where('user_id', $user->id)->where('is_blocked', false)->count();
            if ($activeCount >= max($limit, 1)) {
                return [
                    'error_code' => 'DEVICE_LIMIT_REACHED',
                    'error_message' => 'You reached the maximum number of devices. Ask your teacher to remove an old device.',
                    'status' => 403,
                ];
            }
        }

        $device = UserDevice::query()->updateOrCreate(
            ['user_id' => $user->id, 'device_id' => $deviceId],
            ['device_name' => $deviceName ?? $existing?->device_name, 'ip_address' => $ip, 'last_used_at' => now()],
        );

        return ['device' => $device];
    }
}
