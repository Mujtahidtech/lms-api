<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Actions\LogoutAction;
use App\Domain\Identity\Actions\RegisterSupervisorAction;
use App\Domain\Identity\Http\Requests\LoginRequest;
use App\Domain\Identity\Http\Requests\RegisterSupervisorRequest;
use App\Domain\Identity\Http\Resources\UserResource;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController
{
    public function mujtahidAdminRegister(
        RegisterSupervisorRequest $request,
        RegisterSupervisorAction $action,
    ): JsonResponse {
        /** @var array{name: string, email: string, password: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return ApiResponse::success([
            'user' => UserResource::make($result['user']),
            'token' => $result['token'],
        ], [], 201);
    }

    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        /** @var array{email?: ?string, login?: ?string, password: string, device_id?: ?string, device_name?: ?string} $validated */
        $validated = $request->validated();
        $result = $action->execute(
            (string) ($validated['email'] ?? $validated['login'] ?? ''),
            $validated['password'],
            $validated['device_id'] ?? null,
            $validated['device_name'] ?? null,
            $request->ip(),
        );

        if (isset($result['error_code'])) {
            return ApiResponse::error(
                $result['error_code'],
                $result['error_message'] ?? 'Authentication failed.',
                [],
                $result['status'] ?? 401,
            );
        }

        return ApiResponse::success([
            'user' => UserResource::make($result['user']),
            'token' => $result['token'],
        ]);
    }

    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        $action->execute($request->bearerToken());

        return ApiResponse::success(['logged_out' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'center',
            'teacher.center',
            'student.center',
            'student.teacher.user',
            'guardian.students.user',
            'assistant',
        ]);

        $subscriber = Access::subscriber($user);

        return ApiResponse::success([
            'user' => UserResource::make($user),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'assistant_permissions' => $user->assistant->permissions ?? [],
            'subscription' => $subscriber && ! $user->isSupervisor() ? app(SubscriptionService::class)->summary($subscriber) : null,
        ]);
    }
}
