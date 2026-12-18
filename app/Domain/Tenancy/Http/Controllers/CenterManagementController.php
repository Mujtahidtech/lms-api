<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Tenancy\Actions\CreateCenterTeacherAction;
use App\Domain\Tenancy\Http\Requests\StoreCenterTeacherRequest;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Domain\Tenancy\Models\Center;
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
}
