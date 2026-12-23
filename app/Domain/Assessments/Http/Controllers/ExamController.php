<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Http\Controllers;

use App\Domain\Assessments\Models\AttemptAnswer;
use App\Domain\Assessments\Models\Exam;
use App\Domain\Assessments\Models\ExamAttempt;
use App\Domain\Assessments\Models\Question;
use App\Domain\Assessments\Services\ExamService;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Chapter;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\Unit;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\FileStorage;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

final class ExamController
{
    public function __construct(private readonly ExamService $exams) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Exam::query()->withCount('questions');

        if ($user->role === UserRole::Student) {
            $this->exams->scopeForStudent($query, $user->student);
        } else {
            Access::requireStaff($user);
            Access::scope($query, $user);
            $query->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));
        }

        $page = $query
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('group_id'), fn ($q, $g) => $q->where('group_id', $g))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'exams');
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'exams.grade');
        $data = $this->validated($request, true);
        [$centerId, $teacherId] = $this->resolveOwner($request, $data);
        unset($data['teacher_id']);

        $exam = Exam::create($data + ['center_id' => $centerId, 'teacher_id' => $teacherId, 'status' => $data['status'] ?? 'draft']);
        Audit::log($user, 'exam.created', $exam);

        return ApiResponse::success(['exam' => $exam], [], 201);
    }

    public function show(Request $request, Exam $exam): JsonResponse
    {
        $user = $request->user();
        if ($user->role === UserRole::Student) {
            abort_unless($this->exams->studentCanSee($exam, $user->student), 403, 'This exam is not available to you.');

            return ApiResponse::success([
                'exam' => $exam->loadCount('questions'),
                'my_attempts' => $exam->attempts()->where('student_id', $user->student->id)->latest()->get(),
                'is_open' => $exam->isOpen(),
            ]);
        }

        Access::authorize($user, $exam);

        return ApiResponse::success(['exam' => $exam->load('questions.options')->loadCount('attempts')]);
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        Access::authorize($request->user(), $exam, 'exams.grade');
        $data = $this->validated($request, false);
        unset($data['teacher_id']);
        $exam->update($data);

        return ApiResponse::success(['exam' => $exam->fresh()]);
    }

    public function destroy(Request $request, Exam $exam): JsonResponse
    {
        Access::authorize($request->user(), $exam, 'exams.grade');
        $exam->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function attachQuestions(Request $request, Exam $exam): JsonResponse
    {
        Access::authorize($request->user(), $exam, 'exams.grade');
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_id' => ['required', 'string', 'exists:questions,id'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'questions.*.sort' => ['nullable', 'integer'],
        ]);

        $sort = (int) DB::table('exam_questions')->where('exam_id', $exam->id)->max('sort');
        foreach ($data['questions'] as $row) {
            $question = Question::query()->with('bank')->findOrFail($row['question_id']);
            Access::authorize($request->user(), $question->bank);
            if (! $question->bank->is_active) {
                throw ValidationException::withMessages(['questions' => ['This question bank is turned off.']]);
            }
            $pivot = ['points' => $row['points'] ?? $question->points, 'sort' => $row['sort'] ?? ++$sort];
            if ($exam->questions()->where('questions.id', $question->id)->exists()) {
                $exam->questions()->updateExistingPivot($question->id, $pivot);
            } else {
                $exam->questions()->attach($question->id, $pivot + ['id' => (string) Str::ulid()]);
            }
        }

        return ApiResponse::success(['exam' => $exam->load('questions.options')]);
    }

    public function detachQuestions(Request $request, Exam $exam): JsonResponse
    {
        Access::authorize($request->user(), $exam, 'exams.grade');
        $ids = $request->validate(['question_ids' => ['required', 'array', 'min:1'], 'question_ids.*' => ['string']])['question_ids'];
        $exam->questions()->detach($ids);

        return ApiResponse::success(['exam' => $exam->load('questions.options')]);
    }

    // ---------- Student flow ----------

    public function myExams(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students have exams.');
        $student = $user->student;

        $exams = $this->exams->scopeForStudent(Exam::query(), $student)
            ->withCount('questions')
            ->with(['attempts' => fn ($q) => $q->where('student_id', $student->id)->latest()])
            ->orderByRaw('opens_at IS NULL, opens_at DESC')
            ->get();

        return ApiResponse::success([
            'exams' => $exams->map(fn (Exam $e) => collect($e->toArray())->except('attempts')->all() + [
                'is_open' => $e->isOpen(),
                'attempts_used' => $e->attempts->count(),
                'attempts_left' => max($e->max_attempts - $e->attempts->count(), 0),
                'best_score' => $e->attempts->max('score'),
                'last_attempt' => $e->attempts->first(),
            ]),
        ]);
    }

    public function start(Request $request, Exam $exam): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students take exams.');

        $attempt = $this->exams->start($exam, $user->student);

        return ApiResponse::success([
            'attempt' => $attempt,
            'server_time' => now()->toISOString(),
            'questions' => $this->exams->paperFor($attempt),
        ], [], 201);
    }

    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student?->id === $attempt->student_id, 403, 'This action is unauthorized.');

        $data = $request->validate([
            'answers' => ['present', 'array'],
            'answers.*.question_id' => ['required', 'string'],
            'answers.*.option_id' => ['nullable', 'string'],
            'answers.*.boolean_answer' => ['nullable', 'boolean'],
            'answers.*.essay_text' => ['nullable', 'string', 'max:20000'],
            'answers.*.essay_image' => ['nullable', 'image', 'max:8192'],
        ]);

        $answers = [];
        foreach ($data['answers'] as $i => $answer) {
            $answer['essay_image'] = $request->file("answers.{$i}.essay_image");
            $answers[] = $answer;
        }

        $attempt = $this->exams->submit($attempt, $answers);
        $exam = $attempt->exam;
        $reveal = $exam->show_result_immediately && $attempt->status === 'graded';

        return ApiResponse::success([
            'attempt' => $reveal ? $this->exams->result($attempt, true) : collect($attempt->toArray())->only(['id', 'status', 'submitted_at'])->all(),
            'result_visible' => $reveal,
        ]);
    }

    public function showAttempt(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $user = $request->user();
        $exam = $attempt->exam;

        if ($user->role === UserRole::Student) {
            abort_unless($user->student?->id === $attempt->student_id, 403, 'This action is unauthorized.');
            if ($attempt->status === 'in_progress') {
                return ApiResponse::success(['attempt' => $attempt, 'questions' => $this->exams->paperFor($attempt), 'server_time' => now()->toISOString()]);
            }
            $reveal = $attempt->status === 'graded' && ($exam->show_result_immediately || ! $exam->isOpen());

            return ApiResponse::success([
                'attempt' => $reveal ? $this->exams->result($attempt, true) : collect($attempt->toArray())->only(['id', 'status', 'submitted_at'])->all(),
                'result_visible' => $reveal,
            ]);
        }

        Access::authorize($user, $exam);

        return ApiResponse::success(['attempt' => $this->exams->result($attempt->load('student.user:id,name,slug'), true)]);
    }

    public function grade(Request $request, ExamAttempt $attempt): JsonResponse
    {
        Access::authorize($request->user(), $attempt->exam, 'exams.grade');
        $data = $request->validate([
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.answer_id' => ['required', 'string'],
            'grades.*.points_awarded' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $attempt = $this->exams->grade($attempt, $data['grades'], $request->user(), $data['note'] ?? null);
        Audit::log($request->user(), 'exam.attempt.graded', $attempt);

        return ApiResponse::success(['attempt' => $this->exams->result($attempt, true)]);
    }

    /** Delete a student's attempt (answers included) so the student can take the exam again. */
    public function destroyAttempt(Request $request, ExamAttempt $attempt): JsonResponse
    {
        Access::authorize($request->user(), $attempt->exam, 'exams.grade');
        $attempt->delete();
        Audit::log($request->user(), 'exam.attempt.deleted', $attempt->exam);

        return ApiResponse::success(['deleted' => true]);
    }

    /** Signed route for the photo a student answered with. */
    public function answerImage(AttemptAnswer $answer): Response
    {
        abort_unless($answer->answer_image_path !== null, 404);

        return FileStorage::serve($answer->answer_image_path);
    }

    public function results(Request $request, Exam $exam): JsonResponse
    {
        Access::authorize($request->user(), $exam);

        $page = $this->resultsQuery($request, $exam)->paginate(ApiResponse::perPage($request));
        $all = $exam->attempts()->whereIn('status', ['graded', 'submitted']);

        return ApiResponse::paginated($page, 'attempts', fn (ExamAttempt $a) => $this->exams->result($a, false), [
            'stats' => [
                'attempts' => (clone $all)->count(),
                'average_score' => round((float) (clone $all)->avg('score'), 2),
                'max_score' => (float) $exam->questions()->sum('exam_questions.points'),
                'pending_grading' => $exam->attempts()->where('status', 'submitted')->count(),
            ],
        ]);
    }

    public function exportResults(Request $request, Exam $exam): BinaryFileResponse
    {
        Access::authorize($request->user(), $exam);
        $attempts = $this->resultsQuery($request, $exam)->get();

        return Spreadsheet::download(
            'exam-results-'.$exam->id,
            (string) $request->query('format', 'csv'),
            ['student', 'slug', 'attempt_no', 'score', 'max_score', 'percent', 'status', 'submitted_at'],
            $attempts->map(fn (ExamAttempt $a) => [
                $a->student?->user?->name, $a->student?->user?->slug, $a->attempt_no, $a->score, $a->max_score,
                $a->max_score > 0 && $a->score !== null ? round($a->score * 100 / $a->max_score, 1) : null,
                $a->status, $a->submitted_at?->toDateTimeString(),
            ]),
        );
    }

    /** @return Builder<ExamAttempt> */
    private function resultsQuery(Request $request, Exam $exam): Builder
    {
        return $exam->attempts()->getQuery()
            ->with('student.user:id,name,slug')
            ->where('status', '!=', 'in_progress')
            ->when($request->query('group_id'), fn ($q, $g) => $q->whereHas('student.groups', fn ($w) => $w->where('groups.id', $g)))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('score');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveOwner(Request $request, array $data): array
    {
        $user = $request->user();
        $anchor = match (true) {
            ! empty($data['lesson_id']) => Lesson::query()->findOrFail($data['lesson_id'])->course,
            ! empty($data['chapter_id']) => Chapter::query()->findOrFail($data['chapter_id'])->course,
            ! empty($data['unit_id']) => Unit::query()->findOrFail($data['unit_id'])->course,
            ! empty($data['course_id']) => Course::query()->findOrFail($data['course_id']),
            default => null,
        };
        if ($anchor !== null) {
            Access::authorize($user, $anchor, 'exams.grade');
            if (! empty($data['course_id']) && $data['course_id'] !== $anchor->id) {
                throw ValidationException::withMessages(['course_id' => ['course_id does not match the selected unit/chapter/lesson.']]);
            }

            return [$anchor->center_id, $anchor->teacher_id];
        }

        if (! empty($data['group_id'])) {
            $group = Group::query()->findOrFail($data['group_id']);
            Access::authorize($user, $group, 'exams.grade');

            return [$group->center_id, $group->teacher_id];
        }

        return Access::ownership($user, $data['teacher_id'] ?? null, teacherRequired: false);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title_ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'duration_minutes' => [$creating ? 'required' : 'sometimes', 'integer', 'min:1', 'max:600'],
            'course_id' => [$creating ? 'nullable' : 'prohibited', 'string', 'exists:courses,id'],
            'unit_id' => [$creating ? 'nullable' : 'prohibited', 'string', 'exists:units,id'],
            'chapter_id' => [$creating ? 'nullable' : 'prohibited', 'string', 'exists:chapters,id'],
            'lesson_id' => [$creating ? 'nullable' : 'prohibited', 'string', 'exists:lessons,id'],
            'group_id' => ['nullable', 'string', 'exists:groups,id'],
            'teacher_id' => ['nullable', 'string'],
            'is_surprise' => ['sometimes', 'boolean'],
            'show_result_immediately' => ['sometimes', 'boolean'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'max_attempts' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'pass_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after:opens_at'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'closed'])],
        ]);

        // Fill course_id from the most specific anchor so student targeting works.
        if ($creating && empty($data['course_id'])) {
            $data['course_id'] = match (true) {
                ! empty($data['lesson_id']) => Lesson::query()->whereKey($data['lesson_id'])->value('course_id'),
                ! empty($data['chapter_id']) => Chapter::query()->whereKey($data['chapter_id'])->value('course_id'),
                ! empty($data['unit_id']) => Unit::query()->whereKey($data['unit_id'])->value('course_id'),
                default => null,
            };
        }

        return $data;
    }
}
