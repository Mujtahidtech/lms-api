<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Engagement\Models\AttendanceRecord;
use App\Domain\Engagement\Services\Notifier;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AttendanceController
{
    public function index(Request $request): JsonResponse
    {
        $page = $this->filtered($request)
            ->with(['student.user:id,name,slug', 'group:id,name_ar,name_en', 'course:id,title_ar,title_en'])
            ->latest('date')
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'records');
    }

    public function store(Request $request, Notifier $notifier): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'attendance.take');

        $data = $request->validate([
            'course_id' => ['required_without:group_id', 'nullable', 'string', 'exists:courses,id'],
            'group_id' => ['required_without:course_id', 'nullable', 'string', 'exists:groups,id'],
            'lesson_id' => ['nullable', 'string', 'exists:lessons,id'],
            'date' => ['nullable', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'string', 'exists:students,id'],
            'records.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'excused'])],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $course = ! empty($data['course_id']) ? Course::query()->findOrFail($data['course_id']) : null;
        $group = ! empty($data['group_id']) ? Group::query()->findOrFail($data['group_id']) : null;
        $anchor = $course ?? $group;
        Access::authorize($user, $anchor, 'attendance.take');
        if ($course && $group) {
            Access::authorize($user, $group, 'attendance.take');
        }
        if (! empty($data['lesson_id']) && Lesson::query()->whereKey($data['lesson_id'])->value('course_id') !== $course?->id) {
            throw ValidationException::withMessages(['lesson_id' => ['The lesson does not belong to this course.']]);
        }

        $date = Carbon::parse($data['date'] ?? now())->toDateString();
        $students = Student::query()->whereIn('id', collect($data['records'])->pluck('student_id'))->get()->keyBy('id');

        $saved = DB::transaction(function () use ($data, $students, $anchor, $course, $group, $date, $user): array {
            $rows = [];
            foreach ($data['records'] as $record) {
                $student = $students[$record['student_id']];
                abort_unless(Access::canManageModel($user, $student), 422, __('Student :id is not yours.', ['id' => $student->id]));

                $row = AttendanceRecord::query()
                    ->where('student_id', $student->id)
                    ->whereDate('date', $date)
                    ->where('group_id', $group?->id)
                    ->where('course_id', $course?->id)
                    ->where('lesson_id', $data['lesson_id'] ?? null)
                    ->first() ?? new AttendanceRecord;

                $wasAbsent = $row->exists && $row->status === 'absent';
                $row->fill([
                    'center_id' => $anchor->center_id,
                    'teacher_id' => $anchor->teacher_id,
                    'student_id' => $student->id,
                    'group_id' => $group?->id,
                    'course_id' => $course?->id,
                    'lesson_id' => $data['lesson_id'] ?? null,
                    'date' => $date,
                    'status' => $record['status'],
                    'note' => $record['note'] ?? null,
                    'recorded_by' => $user->id,
                    'recorded_at' => now(),
                ])->save();

                $rows[] = ['record' => $row, 'notify' => $record['status'] === 'absent' && ! $wasAbsent];
            }

            return $rows;
        });

        foreach ($saved as $item) {
            if ($item['notify']) {
                $student = $students[$item['record']->student_id];
                $where = $group->name_ar ?? $course->title_ar ?? '';
                $notifier->sendToStudentFamily($student, 'absence', [
                    'title_ar' => 'تنبيه غياب',
                    'title_en' => 'Absence alert',
                    'body_ar' => "{$student->user?->name} غائب يوم {$date} ({$where})",
                    'body_en' => "{$student->user?->name} was absent on {$date} ({$where})",
                    'meta' => ['student_id' => $student->id, 'date' => $date, 'group_id' => $group?->id, 'course_id' => $course?->id],
                ], includeStudent: false);
            }
        }

        Audit::log($user, 'attendance.recorded', $anchor, ['date' => $date, 'count' => count($saved)]);

        return ApiResponse::success([
            'date' => $date,
            'records' => array_map(fn ($i) => $i['record'], $saved),
            'summary' => collect($saved)->countBy(fn ($i) => $i['record']->status),
        ], [], 201);
    }

    public function export(Request $request): BinaryFileResponse
    {
        Access::requireStaff($request->user());
        $records = $this->filtered($request)->with(['student.user', 'group', 'course'])->latest('date')->get();

        return Spreadsheet::download(
            'attendance-'.now()->format('Ymd'),
            (string) $request->query('format', 'csv'),
            ['date', 'student', 'slug', 'status', 'group', 'course', 'note'],
            $records->map(fn (AttendanceRecord $r) => [
                $r->date->toDateString(), $r->student?->user?->name, $r->student?->user?->slug, $r->status,
                $r->group?->name_ar, $r->course?->title_ar, $r->note,
            ]),
        );
    }

    /** @return Builder<AttendanceRecord> */
    private function filtered(Request $request): Builder
    {
        $user = $request->user();
        $query = AttendanceRecord::query();

        if ($user->role === UserRole::Student) {
            $query->where('student_id', $user->student?->id);
        } else {
            Access::requireStaff($user);
            Access::scope($query, $user);
        }

        return $query
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('group_id'), fn ($q, $g) => $q->where('group_id', $g))
            ->when($request->query('student_id'), fn ($q, $s) => $q->where('student_id', $s))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('date', $d))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('date', '<=', $d));
    }

    public function update(Request $request, AttendanceRecord $record): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $record, 'attendance.take');
        $record->update($request->validate([
            'status' => ['sometimes', Rule::in(['present', 'absent', 'late', 'excused'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]) + ['recorded_by' => $user->id, 'recorded_at' => now()]);
        Audit::log($user, 'attendance.updated', $record);

        return ApiResponse::success(['record' => $record->fresh()]);
    }

    public function destroy(Request $request, AttendanceRecord $record): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $record, 'attendance.take');
        $record->delete();
        Audit::log($user, 'attendance.deleted', $record);

        return ApiResponse::success(['deleted' => true]);
    }
}
