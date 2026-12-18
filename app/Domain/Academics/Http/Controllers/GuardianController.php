<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Controllers;

use App\Domain\Academics\Actions\CreateGuardianAction;
use App\Domain\Academics\Http\Requests\StoreGuardianRequest;
use App\Domain\Academics\Http\Resources\GuardianResource;
use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class GuardianController
{
    public function store(StoreGuardianRequest $request, CreateGuardianAction $action): JsonResponse
    {
        /** @var array{student_id: string, name: string} $validated */
        $validated = $request->validated();

        $student = Student::query()
            ->where('id', $validated['student_id'])
            ->orWhere('user_id', $validated['student_id'])
            ->firstOrFail();

        Gate::authorize('createForStudent', [Guardian::class, $student]);

        $result = $action->execute($request->user(), $student, $validated['name']);

        return ApiResponse::success([
            'guardian' => GuardianResource::make($result['guardian']),
            'credentials' => [
                'slug' => $result['slug'],
                'password' => $result['password'],
            ],
        ], [], 201);
    }
}
