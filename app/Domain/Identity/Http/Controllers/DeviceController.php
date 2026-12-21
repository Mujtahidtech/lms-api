<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Models\UserDevice;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final class DeviceController
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $userId = $request->query('user_id');
        $target = is_string($userId) && $userId !== '' ? User::query()->findOrFail($userId) : $actor;

        if ($target->id !== $actor->id) {
            $this->authorizeManage($actor, $target);
        }

        return ApiResponse::success([
            'devices' => $target->devices()->latest('last_used_at')->get(),
        ]);
    }

    public function update(Request $request, UserDevice $device): JsonResponse
    {
        $this->authorizeManage($request->user(), $device->user);
        $data = $request->validate(['is_blocked' => ['required', 'boolean']]);

        $device->update($data);
        if ($device->is_blocked) {
            $this->revokeTokens($device);
        }

        return ApiResponse::success(['device' => $device->fresh()]);
    }

    public function destroy(Request $request, UserDevice $device): JsonResponse
    {
        $actor = $request->user();
        if ($device->user_id !== $actor->id) {
            $this->authorizeManage($actor, $device->user);
        }

        $this->revokeTokens($device);
        $device->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    private function revokeTokens(UserDevice $device): void
    {
        PersonalAccessToken::query()
            ->where('tokenable_id', $device->user_id)
            ->where('name', 'device:'.$device->id)
            ->delete();
    }

    private function authorizeManage(User $actor, User $target): void
    {
        if ($actor->isSupervisor()) {
            return;
        }

        $student = Student::query()->where('user_id', $target->id)->first();
        abort_unless($student && Access::canManageModel($actor, $student, 'students.manage'), 403, 'This action is unauthorized.');
    }
}
