<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Controllers;

use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Academics\Http\Requests\StoreStudentRequest;
use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Academics\Models\Student;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StudentController
{
    public function store(StoreStudentRequest $request, CreateStudentAction $action): JsonResponse
    {
        Gate::authorize('create', Student::class);

        /** @var array{name: string, mobile?: ?string, email?: ?string, parent_mobile: string, teacher_id?: ?string, center_id?: ?string, group_id?: ?string, sibling_group_code?: ?string} $validated */
        $validated = $request->validated();
        $result = $action->execute($request->user(), $validated);

        if (! empty($validated['group_id'])) {
            $group = Group::query()->findOrFail($validated['group_id']);
            Access::authorize($request->user(), $group);
            $group->students()->syncWithoutDetaching([$result['student']->id]);
            event(new GroupMembersChanged($group));
        }

        return ApiResponse::success([
            'student' => StudentResource::make($result['student']),
            'credentials' => [
                'slug' => $result['slug'],
                'password' => $result['password'],
            ],
        ], [], 201);
    }
}
