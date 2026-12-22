<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Http\Controllers;

use App\Domain\Assessments\Events\AssignmentGraded;
use App\Domain\Assessments\Models\Assignment;
use App\Domain\Assessments\Models\AssignmentSubmission;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class AssignmentController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Assignment::query()->with('course:id,title_ar,title_en')->withCount('submissions');

        if ($user->role === UserRole::Student) {
            $student = $user->student;
            $query->where('is_active', true)->whereIn('course_id', Enrollment::query()->select('course_id')->where('student_id', $student->id)->where('status', 'active'))
                ->where(fn ($q) => $q->whereNull('group_id')->orWhereIn('group_id', $student->groups()->select('groups.id')))
                ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)]);
        } else {
            Access::requireStaff($user);
            Access::scope($query, $user);
        }

        $page = $query
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('lesson_id'), fn ($q, $l) => $q->where('lesson_id', $l))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'assignments');
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'course_id' => ['required', 'string', 'exists:courses,id'],
            'lesson_id' => ['nullable', 'string', 'exists:lessons,id'],
            'group_id' => ['nullable', 'string', 'exists:groups,id'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'due_at' => ['nullable', 'date'],
            'file' => ['nullable', 'file', 'max:'.config('lms.uploads.max_file_kb')],
        ]);

        $course = Course::query()->findOrFail($data['course_id']);
        Access::authorize($user, $course, 'courses.manage');
        if (! empty($data['lesson_id']) && Lesson::query()->whereKey($data['lesson_id'])->value('course_id') !== $course->id) {
            throw ValidationException::withMessages(['lesson_id' => ['The lesson does not belong to this course.']]);
        }
        if (! empty($data['group_id'])) {
            Access::authorize($user, Group::query()->findOrFail($data['group_id']));
        }

        $attributes = collect($data)->except('file')->all() + ['center_id' => $course->center_id, 'teacher_id' => $course->teacher_id];
        if ($request->hasFile('file')) {
            $attributes['attachment_path'] = FileStorage::put($request->file('file'), 'assignments');
        }

        $assignment = Assignment::create($attributes);
        Audit::log($user, 'assignment.created', $assignment);

        return ApiResponse::success(['assignment' => $assignment], [], 201);
    }

    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        $user = $request->user();
        $data = ['assignment' => $assignment->load('course:id,title_ar,title_en')];

        if ($user->role === UserRole::Student) {
            $this->ensureStudentCanSee($request, $assignment);
            $data['my_submission'] = $assignment->submissions()->where('student_id', $user->student->id)->first();
        } else {
            Access::authorize($user, $assignment);
            $data['submissions_count'] = $assignment->submissions()->count();
        }

        $data['attachment_url'] = $assignment->attachment_path
            ? FileStorage::link($assignment->attachment_path, 'media.assignment', ['assignment' => $assignment->id], now()->addMinutes(60), basename($assignment->attachment_path), null, true)
            : null;

        return ApiResponse::success($data);
    }

    public function update(Request $request, Assignment $assignment): JsonResponse
    {
        Access::authorize($request->user(), $assignment, 'courses.manage');
        $assignment->update($request->validate([
            'title_ar' => ['sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'max_score' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'due_at' => ['nullable', 'date'],
        ]));

        return ApiResponse::success(['assignment' => $assignment->fresh()]);
    }

    public function destroy(Request $request, Assignment $assignment): JsonResponse
    {
        Access::authorize($request->user(), $assignment, 'courses.manage');
        $assignment->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function submit(Request $request, Assignment $assignment): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students submit assignments.');
        $this->ensureStudentCanSee($request, $assignment);

        $data = $request->validate([
            'file' => ['required_without:notes', 'nullable', 'file', 'max:'.config('lms.uploads.max_file_kb')],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $existing = $assignment->submissions()->where('student_id', $user->student->id)->first();
        abort_if($existing?->graded_at !== null, 422, 'This assignment was already graded.');

        $path = $request->hasFile('file')
            ? FileStorage::put($request->file('file'), "submissions/{$assignment->id}")
            : $existing?->file_path;

        $submission = AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $user->student->id],
            [
                'file_path' => $path,
                'notes' => $data['notes'] ?? null,
                'submitted_at' => now(),
                'is_late' => $assignment->due_at !== null && $assignment->due_at->isPast(),
            ],
        );

        return ApiResponse::success(['submission' => $submission], [], 201);
    }

    public function submissions(Request $request, Assignment $assignment): JsonResponse
    {
        Access::authorize($request->user(), $assignment);
        $page = $assignment->submissions()->with('student.user:id,name,slug')->latest('submitted_at')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'submissions', fn (AssignmentSubmission $s) => $s->toArray() + [
            'file_url' => $s->file_path ? FileStorage::link($s->file_path, 'media.submission', ['submission' => $s->id], now()->addMinutes(60), basename($s->file_path), null, true) : null,
        ]);
    }

    public function grade(Request $request, AssignmentSubmission $submission): JsonResponse
    {
        $user = $request->user();
        $assignment = $submission->assignment;
        Access::authorize($user, $assignment, 'exams.grade');

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.$assignment->max_score],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        $submission->update($data + ['graded_by' => $user->id, 'graded_at' => now()]);
        event(new AssignmentGraded($submission));
        Audit::log($user, 'assignment.graded', $submission);

        return ApiResponse::success(['submission' => $submission->fresh()]);
    }

    /** Remove one student's submission (file included) so the student can hand it in again. */
    public function destroySubmission(Request $request, AssignmentSubmission $submission): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $submission->assignment, 'exams.grade');

        if ($submission->file_path !== null) {
            FileStorage::delete($submission->file_path);
        }
        $submission->delete();
        Audit::log($user, 'assignment.submission_deleted', $submission->assignment);

        return ApiResponse::success(['deleted' => true]);
    }

    public function downloadAttachment(Assignment $assignment): Response
    {
        abort_unless($assignment->attachment_path !== null, 404);

        return FileStorage::serve($assignment->attachment_path, basename($assignment->attachment_path), null, true);
    }

    public function downloadSubmission(AssignmentSubmission $submission): Response
    {
        abort_unless($submission->file_path !== null, 404);

        return FileStorage::serve($submission->file_path, basename($submission->file_path), null, true);
    }

    private function ensureStudentCanSee(Request $request, Assignment $assignment): void
    {
        $student = $request->user()->student;
        $enrolled = Enrollment::query()->where('course_id', $assignment->course_id)->where('student_id', $student->id)->where('status', 'active')->exists();
        $inGroup = $assignment->group_id === null || $student->groups()->where('groups.id', $assignment->group_id)->exists();

        abort_unless($assignment->is_active && $enrolled && $inGroup, 403, 'This assignment is not available to you.');
    }
}
