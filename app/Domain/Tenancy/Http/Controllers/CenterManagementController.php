<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Tenancy\Actions\CreateCenterTeacherAction;
use App\Domain\Tenancy\Http\Requests\StoreCenterTeacherRequest;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CenterManagementController
{
    public function storeTeacher(
        StoreCenterTeacherRequest $request,
        Center $center,
        CreateCenterTeacherAction $action,
    ): JsonResponse {
        Gate::authorize('manageTeachers', $center);

        /** @var array{name: string, mobile: string, email?: ?string, password: string, governorate?: ?string, subject: string, grade_levels?: ?list<string>} $validated */
        $validated = $request->validated();
        $teacher = $action->execute($request->user(), $center, $validated);

        return ApiResponse::success([
            'teacher' => TeacherResource::make($teacher),
        ], [], 201);
    }

    public function teachers(Request $request, Center $center): JsonResponse
    {
        Gate::authorize('view', $center);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $teachers = $center->teachers()
            ->with('user')
            ->withCount('students')
            ->latest()
            ->paginate($perPage);

        return ApiResponse::success([
            'center' => CenterResource::make($center->load('user')),
            'teachers' => TeacherResource::collection($teachers->items()),
        ], [
            'total' => $teachers->total(),
            'current_page' => $teachers->currentPage(),
            'last_page' => $teachers->lastPage(),
        ]);
    }

    public function students(Request $request, Center $center): JsonResponse
    {
        Gate::authorize('view', $center);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $teacherId = $request->query('teacher_id');

        $students = $center->students()
            ->with(['user', 'teacher.user'])
            ->when(is_string($teacherId) && $teacherId !== '', fn ($q) => $q->where('teacher_id', $teacherId))
            ->latest()
            ->paginate($perPage);

        return ApiResponse::success([
            'center' => CenterResource::make($center->load('user')),
            'students' => StudentResource::collection($students->items()),
        ], [
            'total' => $students->total(),
            'current_page' => $students->currentPage(),
            'last_page' => $students->lastPage(),
        ]);
    }

    public function updateTeacher(Request $request, Center $center, Teacher $teacher): JsonResponse
    {
        Gate::authorize('manageTeachers', $center);
        abort_unless($teacher->center_id === $center->id, 404, 'Resource not found.');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'subject_ar' => ['sometimes', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
            'grade_levels' => ['nullable', 'array'],
            'grade_levels.*' => ['string', 'max:100'],
            'password' => ['sometimes', 'string', 'min:8'],
            'status' => ['sometimes', 'in:active,suspended'],
        ]);

        $teacher->update(array_filter([
            'subject' => $data['subject_ar'] ?? null,
            'subject_en' => $data['subject_en'] ?? null,
            'grade_levels' => $data['grade_levels'] ?? null,
        ], fn ($v) => $v !== null));
        $teacher->user->update(array_intersect_key($data, array_flip(['name', 'password', 'status'])));
        if (($data['status'] ?? null) === 'suspended') {
            $teacher->user->tokens()->delete();
        }

        return ApiResponse::success(['teacher' => TeacherResource::make($teacher->fresh(['user', 'center']))]);
    }

    public function destroyTeacher(Request $request, Center $center, Teacher $teacher): JsonResponse
    {
        Gate::authorize('manageTeachers', $center);
        abort_unless($teacher->center_id === $center->id, 404, 'Resource not found.');

        $teacher->user->tokens()->delete();
        $teacher->user->delete();

        return ApiResponse::success(['deleted' => true]);
    }
}
