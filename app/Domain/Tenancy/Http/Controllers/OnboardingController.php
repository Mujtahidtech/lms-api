<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OnboardingController
{
    public function center(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Center && $user->center, 403, 'Only center owners can complete center onboarding.');

        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'address_ar' => ['nullable', 'string', 'max:255'],
            'address_en' => ['nullable', 'string', 'max:255'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'approx_teachers_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'grade_levels' => ['nullable', 'array'],
            'grade_levels.*' => ['string', 'max:100'],
            'student_device_limit' => ['nullable', 'integer', 'min:1', 'max:10'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $user->center->update(array_filter([
            'name' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'address' => $data['address_ar'] ?? null,
            'address_en' => $data['address_en'] ?? null,
            'approx_teachers_count' => $data['approx_teachers_count'] ?? null,
            'grade_levels' => $data['grade_levels'] ?? null,
            'student_device_limit' => $data['student_device_limit'] ?? null,
            'onboarding_completed_at' => now(),
        ], fn ($v) => $v !== null));

        $user->update(array_filter([
            'governorate' => $data['governorate'] ?? null,
            'locale' => $data['locale'] ?? null,
        ], fn ($v) => $v !== null));

        return ApiResponse::success(['center' => CenterResource::make($user->center->fresh('user'))]);
    }

    public function teacher(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Teacher && $user->teacher, 403, 'Only teachers can complete teacher onboarding.');

        $data = $request->validate([
            'subject_ar' => ['required', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
            'grade_levels' => ['nullable', 'array'],
            'grade_levels.*' => ['string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'approx_students_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'student_device_limit' => ['nullable', 'integer', 'min:1', 'max:10'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $user->teacher->update(array_filter([
            'subject' => $data['subject_ar'],
            'subject_en' => $data['subject_en'] ?? null,
            'grade_levels' => $data['grade_levels'] ?? null,
            'approx_students_count' => $data['approx_students_count'] ?? null,
            'student_device_limit' => $data['student_device_limit'] ?? null,
            'onboarding_completed_at' => now(),
        ], fn ($v) => $v !== null));

        $user->update(array_filter([
            'governorate' => $data['governorate'] ?? null,
            'locale' => $data['locale'] ?? null,
        ], fn ($v) => $v !== null));

        return ApiResponse::success(['teacher' => TeacherResource::make($user->teacher->fresh(['user', 'center']))]);
    }
}
