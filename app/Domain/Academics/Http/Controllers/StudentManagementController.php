<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Controllers;

use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Academics\Models\Student;
use App\Domain\Commerce\Services\EnrollmentService;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\PasswordGenerator;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class StudentManagementController
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        Access::requireStaff($actor);

        $page = $this->filtered($request)
            ->with(['user', 'teacher.user', 'groups'])
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'students', fn ($s) => StudentResource::make($s));
    }

    public function show(Request $request, Student $student): JsonResponse
    {
        abort_unless($request->user()->can('view', $student), 403, 'This action is unauthorized.');

        return ApiResponse::success([
            'student' => StudentResource::make($student->load(['user', 'center', 'teacher.user', 'groups'])),
            'guardians' => $student->guardians()->with('user:id,name,slug,mobile')->get(),
        ]);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $student, 'students.manage');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('users', 'name')->where('role', UserRole::Student->value)->ignore($student->user_id)],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')->ignore($student->user_id)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($student->user_id)],
            'parent_mobile' => ['sometimes', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/'],
            'teacher_id' => ['sometimes', 'string'],
            'sibling_group_code' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', Rule::in([AccountStatus::Active->value, AccountStatus::Suspended->value])],
        ]);

        DB::transaction(function () use ($data, $student, $actor): void {
            if (isset($data['teacher_id']) && $data['teacher_id'] !== $student->teacher_id) {
                [$centerId, $teacherId] = Access::ownership($actor, $data['teacher_id']);
                abort_unless($actor->isSupervisor() || $centerId === $student->center_id, 422, 'Teacher must belong to the same center.');
                $student->teacher_id = $teacherId;
            }
            $student->fill(array_intersect_key($data, array_flip(['parent_mobile', 'sibling_group_code'])))->save();
            $student->user->update(array_intersect_key($data, array_flip(['name', 'mobile', 'email', 'status'])));
            if (($data['status'] ?? null) === AccountStatus::Suspended->value) {
                $student->user->tokens()->delete();
            }
        });

        Audit::log($actor, 'student.updated', $student, ['changes' => array_keys($data)]);

        return ApiResponse::success(['student' => StudentResource::make($student->fresh(['user', 'teacher.user', 'groups']))]);
    }

    public function destroy(Request $request, Student $student): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $student, 'students.manage');

        $student->user->tokens()->delete();
        $student->user->delete();
        Audit::log($actor, 'student.deleted', null, ['student_id' => $student->id]);

        return ApiResponse::success(['deleted' => true]);
    }

    public function resetPassword(Request $request, Student $student): JsonResponse
    {
        $actor = $request->user();
        Access::authorize($actor, $student, 'students.manage');

        $password = PasswordGenerator::generate();
        $student->user->update(['password' => $password]);
        $student->user->tokens()->delete();
        Audit::log($actor, 'student.password.reset', $student);

        return ApiResponse::success(['credentials' => ['slug' => $student->user->slug, 'password' => $password]]);
    }

    public function importPreview(Request $request): JsonResponse
    {
        Access::requireStaff($request->user(), 'students.manage');
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']]);

        $rows = Spreadsheet::read($request->file('file'));
        $preview = array_map(fn (array $row, int $i) => $this->validateRow($row, $i + 2), $rows, array_keys($rows));

        return ApiResponse::success([
            'columns' => ['name', 'parent_mobile', 'mobile', 'email', 'sibling_group_code'],
            'total' => count($preview),
            'valid' => count(array_filter($preview, fn ($r) => $r['errors'] === [])),
            'rows' => $preview,
        ]);
    }

    public function importConfirm(Request $request, CreateStudentAction $action, EnrollmentService $enrollments): JsonResponse
    {
        $actor = $request->user();
        Access::requireStaff($actor, 'students.manage');
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
            'teacher_id' => ['nullable', 'string'],
            'group_id' => ['nullable', 'string', 'exists:groups,id'],
            'course_id' => ['nullable', 'string', 'exists:courses,id'],
        ]);

        $group = isset($data['group_id']) ? Group::query()->findOrFail($data['group_id']) : null;
        if ($group) {
            Access::authorize($actor, $group);
        }
        $course = isset($data['course_id']) ? Course::query()->findOrFail($data['course_id']) : null;
        if ($course) {
            Access::authorize($actor, $course);
        }

        $created = [];
        $skipped = [];
        foreach (Spreadsheet::read($request->file('file')) as $i => $row) {
            $checked = $this->validateRow($row, $i + 2);
            if ($checked['errors'] !== []) {
                $skipped[] = $checked;

                continue;
            }

            try {
                $result = $action->execute($actor, array_filter([
                    'name' => $row['name'],
                    'parent_mobile' => $row['parent_mobile'],
                    'mobile' => $row['mobile'] ?? null,
                    'email' => $row['email'] ?? null,
                    'sibling_group_code' => $row['sibling_group_code'] ?? null,
                    'teacher_id' => $data['teacher_id'] ?? $group->teacher_id ?? $course->teacher_id ?? null,
                ], fn ($v) => $v !== null && $v !== ''));
            } catch (ValidationException|HttpException $e) {
                $skipped[] = $checked + ['errors' => $e instanceof ValidationException ? $e->errors() : [$e->getMessage()]];

                continue;
            }

            $student = $result['student'];
            $group?->students()->syncWithoutDetaching([$student->id]);
            if ($course) {
                $enrollments->enroll($course, $student, 'manual', null, $actor);
            }

            $created[] = [
                'row' => $i + 2,
                'student_id' => $student->id,
                'name' => $student->user->name,
                'slug' => $result['slug'],
                'password' => $result['password'],
            ];
        }

        if ($group) {
            event(new GroupMembersChanged($group));
        }
        Audit::log($actor, 'students.imported', null, ['created' => count($created), 'skipped' => count($skipped)]);

        return ApiResponse::success(['created' => $created, 'skipped' => $skipped], [], 201);
    }

    public function export(Request $request): BinaryFileResponse
    {
        Access::requireStaff($request->user());

        $students = $this->filtered($request)->with(['user', 'teacher.user', 'groups'])->latest()->get();

        return Spreadsheet::download(
            'students-'.now()->format('Ymd-His'),
            (string) $request->query('format', 'csv'),
            ['id', 'name', 'slug', 'mobile', 'email', 'parent_mobile', 'teacher', 'groups', 'sibling_group_code', 'wallet_balance_cents', 'status', 'created_at'],
            $students->map(fn (Student $s) => [
                $s->id, $s->user?->name, $s->user?->slug, $s->user?->mobile, $s->user?->email, $s->parent_mobile,
                $s->teacher?->user?->name, $s->groups->pluck('name_ar')->implode(' | '), $s->sibling_group_code,
                $s->wallet_balance_cents, $s->user?->status?->value, $s->created_at?->toDateTimeString(),
            ]),
        );
    }

    /** @return Builder<Student> */
    private function filtered(Request $request): Builder
    {
        return Access::scope(Student::query(), $request->user())
            ->when($request->query('teacher_id'), fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->query('group_id'), fn ($q, $id) => $q->whereHas('groups', fn ($g) => $g->where('groups.id', $id)))
            ->when($request->query('search'), fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('slug', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%")));
    }

    /**
     * @param  array<string, string>  $row
     * @return array{row: int, data: array<string, string>, errors: array<string, mixed>}
     */
    private function validateRow(array $row, int $line): array
    {
        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->where('role', UserRole::Student->value)],
            'parent_mobile' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/'],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')],
            'sibling_group_code' => ['nullable', 'string', 'max:50'],
        ]);

        return ['row' => $line, 'data' => $row, 'errors' => $validator->errors()->toArray()];
    }
}
