<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Tenancy\Actions\RegisterCenterAction;
use App\Domain\Tenancy\Http\Requests\RegisterCenterRequest;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Support\ApiResponse;
use App\Support\AuthCookie;
use Illuminate\Http\JsonResponse;

final class CenterAuthController
{
    public function register(RegisterCenterRequest $request, RegisterCenterAction $action): JsonResponse
    {
        /** @var array{name: string, email: string, mobile?: ?string, password: string, governorate_ar?: ?string, governorate_en?: ?string, locale?: ?string, approx_teachers_count?: ?int, address_ar?: ?string, address_en?: ?string} $validated */
        $validated = $request->validated();
        $center = $action->execute($validated);

        // Signing up logs the owner in straight away with view-only access until a supervisor approves the account.
        $token = $center->user->createToken('signup')->plainTextToken;

        return AuthCookie::attach($request, ApiResponse::success([
            'center' => CenterResource::make($center),
            'pending_approval' => true,
            'access' => EnsureAccountIsActive::VIEW_ONLY,
            'token' => $token,
        ], [], 201), $token);
    }
}
