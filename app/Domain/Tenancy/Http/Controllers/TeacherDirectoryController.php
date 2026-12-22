<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Domain\Tenancy\Models\Teacher;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class TeacherDirectoryController
{
    public function independent(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $status = $request->query('status');
        $subject = $request->query('subject');
        $governorate = $request->query('governorate');
        $search = $request->query('search');

        $query = Teacher::query()
            ->independent()
            ->with('user')
            ->withCount('students');

        if (is_string($status) && AccountStatus::tryFrom($status) !== null) {
            $query->whereHas('user', fn ($q) => $q->where('status', $status));
        }

        if (is_string($subject) && $subject !== '') {
            $like = '%'.trim($subject).'%';
            $query->where(fn ($q) => $q->where('subject_ar', 'like', $like)->orWhere('subject_en', 'like', $like));
        }

        if (is_string($governorate) && $governorate !== '') {
            $value = trim($governorate);
            $query->whereHas('user', fn ($q) => $q->where(fn ($w) => $w->where('governorate_ar', $value)->orWhere('governorate_en', $value)));
        }

        if (is_string($search) && $search !== '') {
            $term = trim($search);
            $query->whereHas('user', function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%");
            });
        }

        $teachers = $query->latest()->paginate($perPage);

        return ApiResponse::success([
            'teachers' => TeacherResource::collection($teachers->items()),
        ], [
            'total' => $teachers->total(),
            'current_page' => $teachers->currentPage(),
            'last_page' => $teachers->lastPage(),
        ]);
    }

    public function centerTeachers(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $centerId = $request->query('center_id');
        $status = $request->query('status');
        $subject = $request->query('subject');
        $governorate = $request->query('governorate');
        $search = $request->query('search');

        $query = Teacher::query()
            ->centerAffiliated()
            ->with(['user', 'center'])
            ->withCount('students');

        if (is_string($centerId) && $centerId !== '') {
            $query->where('center_id', trim($centerId));
        }

        if (is_string($status) && AccountStatus::tryFrom($status) !== null) {
            $query->whereHas('user', fn ($q) => $q->where('status', $status));
        }

        if (is_string($subject) && $subject !== '') {
            $like = '%'.trim($subject).'%';
            $query->where(fn ($q) => $q->where('subject_ar', 'like', $like)->orWhere('subject_en', 'like', $like));
        }

        if (is_string($governorate) && $governorate !== '') {
            $value = trim($governorate);
            $query->whereHas('user', fn ($q) => $q->where(fn ($w) => $w->where('governorate_ar', $value)->orWhere('governorate_en', $value)));
        }

        if (is_string($search) && $search !== '') {
            $term = trim($search);
            $query->whereHas('user', function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%");
            });
        }

        $teachers = $query->latest()->paginate($perPage);

        return ApiResponse::success([
            'teachers' => TeacherResource::collection($teachers->items()),
        ], [
            'total' => $teachers->total(),
            'current_page' => $teachers->currentPage(),
            'last_page' => $teachers->lastPage(),
        ]);
    }

    public function students(Request $request, Teacher $teacher): JsonResponse
    {
        Gate::authorize('viewStudents', $teacher);

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $students = $teacher->students()
            ->with(['user', 'center', 'teacher.user'])
            ->latest()
            ->paginate($perPage);

        return ApiResponse::success([
            'teacher' => TeacherResource::make($teacher->load(['user', 'center'])),
            'students' => StudentResource::collection($students->items()),
        ], [
            'total' => $students->total(),
            'current_page' => $students->currentPage(),
            'last_page' => $students->lastPage(),
        ]);
    }
}
