<?php

declare(strict_types=1);

namespace App\Domain\Team\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class GroupController
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        Access::requireStaff($actor);

        $page = Access::scope(Group::query(), $actor)
            ->withCount('students')
            ->with('teacher.user:id,name')
            ->when($request->query('teacher_id'), fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name_ar', 'like', "%{$s}%")->orWhere('name_en', 'like', "%{$s}%")))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'groups');
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();
        Access::requireStaff($actor, 'groups.manage');
        $data = $this->validated($request, true);

        [$centerId, $teacherId] = Access::ownership($actor, $data['teacher_id'] ?? null, teacherRequired: false);
        unset($data['teacher_id']);

        $group = Group::create($data + ['center_id' => $centerId, 'teacher_id' => $teacherId]);
        Audit::log($actor, 'group.created', $group);

        return ApiResponse::success(['group' => $group], [], 201);
    }

    public function show(Request $request, Group $group): JsonResponse
    {
        Access::authorize($request->user(), $group);

        return ApiResponse::success([
            'group' => $group->load(['teacher.user:id,name', 'students.user:id,name,slug,mobile'])->loadCount('students'),
        ]);
    }

    public function update(Request $request, Group $group): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $group, 'groups.manage');
        $data = $this->validated($request, false);
        unset($data['teacher_id']);

        $group->update($data);
        Audit::log($actor, 'group.updated', $group);

        return ApiResponse::success(['group' => $group->fresh()]);
    }

    public function destroy(Request $request, Group $group): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $group, 'groups.manage');
        $group->delete();
        Audit::log($actor, 'group.deleted', null, ['group_id' => $group->id]);

        return ApiResponse::success(['deleted' => true]);
    }

    public function addMembers(Request $request, Group $group): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $group, 'groups.manage');
        $ids = $request->validate(['student_ids' => ['required', 'array', 'min:1'], 'student_ids.*' => ['string']])['student_ids'];

        $students = Student::query()->whereIn('id', $ids)->get();
        foreach ($students as $student) {
            $sameOwner = $group->teacher_id !== null
                ? $student->teacher_id === $group->teacher_id
                : $student->center_id === $group->center_id;
            if (! $sameOwner) {
                throw ValidationException::withMessages(['student_ids' => [__('Student :id does not belong to this group\'s owner.', ['id' => $student->id])]]);
            }
        }
        if ($students->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['student_ids' => ['Some students were not found.']]);
        }

        if ($group->max_students !== null) {
            $after = $group->students()->count() + $students->whereNotIn('id', $group->students()->pluck('students.id'))->count();
            if ($after > $group->max_students) {
                throw ValidationException::withMessages(['student_ids' => [__('The group is limited to :max students.', ['max' => $group->max_students])]]);
            }
        }

        $group->students()->syncWithoutDetaching($students->pluck('id')->all());
        event(new GroupMembersChanged($group));
        Audit::log($actor, 'group.members.added', $group, ['student_ids' => $ids]);

        return ApiResponse::success(['group' => $group->load('students.user:id,name,slug')->loadCount('students')]);
    }

    public function removeMembers(Request $request, Group $group): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $group, 'groups.manage');
        $ids = $request->validate(['student_ids' => ['required', 'array', 'min:1'], 'student_ids.*' => ['string']])['student_ids'];

        $group->students()->detach($ids);
        event(new GroupMembersChanged($group));
        Audit::log($actor, 'group.members.removed', $group, ['student_ids' => $ids]);

        return ApiResponse::success(['group' => $group->load('students.user:id,name,slug')->loadCount('students')]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'name_ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'teacher_id' => ['nullable', 'string'],
            'grade_level_ar' => ['nullable', 'string', 'max:100'],
            'grade_level_en' => ['nullable', 'string', 'max:100'],
            'schedule_ar' => ['nullable', 'string', 'max:255'],
            'schedule_en' => ['nullable', 'string', 'max:255'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);
    }
}
