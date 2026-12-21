<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Controllers;

use App\Domain\Academics\Actions\CreateGuardianAction;
use App\Domain\Academics\Http\Requests\StoreGuardianRequest;
use App\Domain\Academics\Http\Resources\GuardianResource;
use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    /** Guardians of the students the caller manages (optionally of one student). */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'students.manage');

        $page = Guardian::query()
            ->whereHas('students', function ($q) use ($user, $request): void {
                Access::scope($q, $user, 'students.center_id', 'students.teacher_id');
                if ($request->filled('student_id')) {
                    $q->where('students.id', $request->query('student_id'));
                }
            })
            ->with(['user', 'students.user'])
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'guardians', fn (Guardian $g) => GuardianResource::make($g)->resolve($request));
    }

    /** Unlink a guardian from one student; the guardian account stays for its other children. */
    public function detachStudent(Request $request, Guardian $guardian, Student $student): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $student, 'students.manage');
        abort_unless($guardian->students()->whereKey($student->id)->exists(), 404, 'Resource not found.');

        $guardian->students()->detach($student->id);
        Audit::log($user, 'guardian.student_detached', $guardian, ['student_id' => $student->id]);

        return ApiResponse::success(['detached' => true]);
    }

    /** Soft-delete the guardian account (locked out at once). Allowed when the caller manages every child it follows. */
    public function destroy(Request $request, Guardian $guardian): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'students.manage');
        $children = $guardian->students()->get();
        foreach ($children as $child) {
            Access::authorize($user, $child, 'students.manage');
        }
        abort_if($children->isEmpty() && ! $user->isSupervisor(), 403, 'This action is unauthorized.');

        $account = $guardian->user;
        $account?->tokens()->delete();
        $account?->delete();
        Audit::log($user, 'guardian.deleted', $guardian);

        return ApiResponse::success(['deleted' => true]);
    }
}
