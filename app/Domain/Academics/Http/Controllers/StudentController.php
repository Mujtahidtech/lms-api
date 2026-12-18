<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Controllers;

use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Academics\Http\Requests\StoreStudentRequest;
use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Academics\Models\Student;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StudentController
{
    public function store(StoreStudentRequest $request, CreateStudentAction $action): JsonResponse
    {
        Gate::authorize('create', Student::class);

        /** @var array{name: string, mobile?: ?string, email?: ?string, parent_mobile: string, teacher_id?: ?string, center_id?: ?string} $validated */
        $validated = $request->validated();
        $result = $action->execute($request->user(), $validated);

        return ApiResponse::success([
            'student' => StudentResource::make($result['student']),
            'credentials' => [
                'slug' => $result['slug'],
                'password' => $result['password'],
            ],
        ], [], 201);
    }
}
