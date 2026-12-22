<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Support\ApiResponse;
use App\Support\Bilingual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OnboardingController
{
    public function center(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Center && $user->center, 403, 'Only center owners can complete center onboarding.');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            ...Bilingual::rules(['address']),
            ...Bilingual::rules(['governorate'], 100),
            'approx_teachers_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            ...Bilingual::listRules(['grade_levels']),
            'student_device_limit' => ['nullable', 'integer', 'min:1', 'max:10'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $user->center->update(Bilingual::pick($data, ['address', 'grade_levels']) + array_filter([
            'name' => $data['name'] ?? null,
            'approx_teachers_count' => $data['approx_teachers_count'] ?? null,
            'student_device_limit' => $data['student_device_limit'] ?? null,
            'onboarding_completed_at' => now(),
        ], fn ($v) => $v !== null));

        $user->update(Bilingual::pick($data, ['governorate']) + array_filter([
            'locale' => $data['locale'] ?? null,
        ], fn ($v) => $v !== null));

        return ApiResponse::success(['center' => CenterResource::make($user->center->fresh('user'))]);
    }

    public function teacher(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Teacher && $user->teacher, 403, 'Only teachers can complete teacher onboarding.');

        $data = $request->validate([
            ...Bilingual::rules(['subject'], 120),
            ...Bilingual::listRules(['grade_levels']),
            ...Bilingual::rules(['governorate'], 100),
            'approx_students_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'student_device_limit' => ['nullable', 'integer', 'min:1', 'max:10'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $user->teacher->update(Bilingual::pick($data, ['subject', 'grade_levels']) + array_filter([
            'approx_students_count' => $data['approx_students_count'] ?? null,
            'student_device_limit' => $data['student_device_limit'] ?? null,
            'onboarding_completed_at' => now(),
        ], fn ($v) => $v !== null));

        $user->update(Bilingual::pick($data, ['governorate']) + array_filter([
            'locale' => $data['locale'] ?? null,
        ], fn ($v) => $v !== null));

        return ApiResponse::success(['teacher' => TeacherResource::make($user->teacher->fresh(['user', 'center']))]);
    }
}
