<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Tenancy\Actions\RegisterIndependentTeacherAction;
use App\Domain\Tenancy\Http\Requests\RegisterIndependentTeacherRequest;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Support\ApiResponse;
use App\Support\AuthCookie;
use Illuminate\Http\JsonResponse;

final class TeacherAuthController
{
    public function register(
        RegisterIndependentTeacherRequest $request,
        RegisterIndependentTeacherAction $action,
    ): JsonResponse {
        /** @var array{name: string, email: string, mobile?: ?string, password: string, governorate_ar?: ?string, governorate_en?: ?string, locale?: ?string, subject_ar?: ?string, subject_en?: ?string, grade_levels_ar?: ?list<string>, grade_levels_en?: ?list<string>, approx_students_count?: ?int} $validated */
        $validated = $request->validated();
        $teacher = $action->execute($validated);

        // Signing up logs the owner in straight away with view-only access until a supervisor approves the account.
        $token = $teacher->user->createToken('signup')->plainTextToken;

        return AuthCookie::attach($request, ApiResponse::success([
            'teacher' => TeacherResource::make($teacher),
            'pending_approval' => true,
            'access' => EnsureAccountIsActive::VIEW_ONLY,
            'token' => $token,
        ], [], 201), $token);
    }
}
