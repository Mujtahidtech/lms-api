<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Assessments\Events\ExamAttemptGraded;
use App\Domain\Assessments\Models\AttemptAnswer;
use App\Domain\Assessments\Models\Exam;
use App\Domain\Assessments\Models\ExamAttempt;
use App\Domain\Assessments\Models\Question;
use App\Domain\Commerce\Models\Enrollment;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ExamService
{
    /** Published exams this student is targeted by (group, enrolled course, or the owner's general exams). */
    /**
     * @param  Builder<Exam>  $query
     * @return Builder<Exam>
     */
    public function scopeForStudent(Builder $query, Student $student): Builder
    {
        return $query->where('status', 'published')->where(function ($q) use ($student): void {
            $q->whereIn('group_id', $student->groups()->select('groups.id'))
                ->orWhere(function ($w) use ($student): void {
                    $w->whereNull('group_id')->whereIn('course_id', Enrollment::query()->select('course_id')
                        ->where('student_id', $student->id)->where('status', 'active')
                        ->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>', now())));
                })
                ->orWhere(function ($w) use ($student): void {
                    $w->whereNull('group_id')->whereNull('course_id')->where(function ($o) use ($student): void {
                        $o->where('teacher_id', $student->teacher_id);
                        if ($student->center_id) {
                            $o->orWhere(fn ($c) => $c->whereNull('teacher_id')->where('center_id', $student->center_id));
                        }
                    });
                });
        });
    }

    public function studentCanSee(Exam $exam, Student $student): bool
    {
        return $this->scopeForStudent(Exam::query()->whereKey($exam->id), $student)->exists();
    }

    public function start(Exam $exam, Student $student): ExamAttempt
    {
        if (! $this->studentCanSee($exam, $student)) {
            throw new HttpException(403, 'This exam is not available to you.');
        }
        if (! $exam->isOpen()) {
            throw new HttpException(422, 'This exam is not open now.');
        }

        return DB::transaction(function () use ($exam, $student): ExamAttempt {
            $running = ExamAttempt::query()
                ->where('exam_id', $exam->id)->where('student_id', $student->id)
                ->where('status', 'in_progress')->where('expires_at', '>', now())
                ->lockForUpdate()->first();
            if ($running) {
                return $running;
            }

            // Auto-submit any abandoned attempt before counting.
            ExamAttempt::query()->where('exam_id', $exam->id)->where('student_id', $student->id)
                ->where('status', 'in_progress')->get()->each(fn (ExamAttempt $a) => $this->finalize($a));

            $used = ExamAttempt::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->count();
            if ($used >= $exam->max_attempts) {
                throw new HttpException(422, 'You used all attempts for this exam.');
            }

            $expires = now()->addMinutes($exam->duration_minutes);
            if ($exam->closes_at && $exam->closes_at->lt($expires)) {
                $expires = $exam->closes_at->copy();
            }

            return ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'attempt_no' => $used + 1,
                'started_at' => now(),
                'expires_at' => $expires,
                'max_score' => (float) $exam->questions()->sum('exam_questions.points'),
                'status' => 'in_progress',
            ]);
        });
    }

    /** Questions for the student: no correct answers. */
    public function paperFor(ExamAttempt $attempt): array
    {
        $exam = $attempt->exam;
        $questions = $exam->questions()->with('options')->get();
        if ($exam->shuffle_questions) {
            // Stable per attempt, so reloading the paper keeps the same order.
            $questions = $questions->sortBy(fn (Question $q) => crc32($attempt->id.$q->id))->values();
        }

        // Image links must outlive the exam timer, whatever its length.
        $linksExpire = now()->addMinutes((int) config('lms.uploads.temporary_url_minutes', 120))->max($attempt->expires_at->copy()->addMinutes(5));

        return $questions->map(fn (Question $q) => [
            'id' => $q->id,
            'type' => $q->type,
            'body' => $q->toArray()['body'],
            'body_ar' => $q->body_ar,
            'body_en' => $q->body_en,
            'image_url' => $q->imageLink($linksExpire),
            'points' => (float) $q->pivot->points,
            'allow_image_answer' => $q->allow_image_answer,
            'options' => $q->type === 'mcq'
                ? $q->options->map(fn ($o) => ['id' => $o->id, 'body' => $o->toArray()['body'], 'body_ar' => $o->body_ar, 'body_en' => $o->body_en])->values()
                : [],
        ])->values()->all();
    }

    /**
     * @param  list<array{question_id: string, option_id?: ?string, boolean_answer?: ?bool, essay_text?: ?string, essay_image?: ?UploadedFile}>  $answers
     */
    public function submit(ExamAttempt $attempt, array $answers): ExamAttempt
    {
        if ($attempt->status !== 'in_progress') {
            throw new HttpException(422, 'This attempt was already submitted.');
        }
        // 60 seconds network grace after the timer.
        if ($attempt->expires_at->copy()->addSeconds(60)->isPast()) {
            $answers = [];
        }

        return DB::transaction(function () use ($attempt, $answers): ExamAttempt {
            $questionIds = $attempt->exam->questions()->pluck('questions.id')->all();

            foreach ($answers as $answer) {
                if (! in_array($answer['question_id'], $questionIds, true)) {
                    continue;
                }
                $image = $answer['essay_image'] ?? null;
                $path = ($image ? FileStorage::put($image, "attempts/{$attempt->id}") : null);

                AttemptAnswer::query()->updateOrCreate(
                    ['exam_attempt_id' => $attempt->id, 'question_id' => $answer['question_id']],
                    array_filter([
                        'selected_option_id' => $answer['option_id'] ?? null,
                        'boolean_answer' => $answer['boolean_answer'] ?? null,
                        'essay_text' => $answer['essay_text'] ?? null,
                        'answer_image_path' => $path,
                    ], fn ($v) => $v !== null),
                );
            }

            return $this->finalize($attempt);
        });
    }

    /** Auto-grade objective questions; essays wait for manual grading. */
    public function finalize(ExamAttempt $attempt): ExamAttempt
    {
        $exam = $attempt->exam;
        $questions = $exam->questions()->with('options')->get()->keyBy('id');
        $answers = $attempt->answers()->get()->keyBy('question_id');
        $pendingEssay = false;

        foreach ($questions as $question) {
            $points = (float) $question->pivot->points;
            $answer = $answers->get($question->id);

            if ($question->type === 'essay') {
                if ($answer && ($answer->essay_text || $answer->answer_image_path)) {
                    $pendingEssay = $pendingEssay || $answer->points_awarded === null;
                }

                continue;
            }

            if (! $answer) {
                continue;
            }

            $correct = $question->type === 'mcq'
                ? (bool) $question->options->firstWhere('id', $answer->selected_option_id)?->is_correct
                : $answer->boolean_answer !== null && $answer->boolean_answer === $question->correct_boolean;

            $answer->update(['is_correct' => $correct, 'points_awarded' => $correct ? $points : 0]);
        }

        $attempt->update([
            'submitted_at' => $attempt->submitted_at ?? now(),
            'max_score' => (float) $questions->sum(fn ($q) => (float) $q->pivot->points),
            'score' => (float) $attempt->answers()->sum('points_awarded'),
            'status' => $pendingEssay ? 'submitted' : 'graded',
        ]);

        if (! $pendingEssay) {
            event(new ExamAttemptGraded($attempt));
        }

        return $attempt->fresh();
    }

    /** @param  list<array{answer_id: string, points_awarded: float|int}>  $grades */
    public function grade(ExamAttempt $attempt, array $grades, User $grader, ?string $note): ExamAttempt
    {
        if ($attempt->status === 'in_progress') {
            throw new HttpException(422, 'The attempt has not been submitted yet.');
        }

        return DB::transaction(function () use ($attempt, $grades, $grader, $note): ExamAttempt {
            $pivotPoints = $attempt->exam->questions()->get()->mapWithKeys(fn ($q) => [$q->id => (float) $q->pivot->points]);

            foreach ($grades as $grade) {
                $answer = AttemptAnswer::query()->whereKey($grade['answer_id'])->where('exam_attempt_id', $attempt->id)->firstOrFail();
                $max = $pivotPoints[$answer->question_id] ?? 0;
                $points = max(0, min((float) $grade['points_awarded'], $max));
                $answer->update(['points_awarded' => $points, 'is_correct' => $points >= $max && $max > 0]);
            }

            $ungraded = $attempt->answers()->whereNull('points_awarded')
                ->whereIn('question_id', $attempt->exam->questions()->where('type', 'essay')->select('questions.id'))
                ->exists();

            $attempt->update([
                'score' => (float) $attempt->answers()->sum('points_awarded'),
                'status' => $ungraded ? 'submitted' : 'graded',
                'graded_by' => $grader->id,
                'grader_note' => $note ?? $attempt->grader_note,
            ]);

            if (! $ungraded) {
                event(new ExamAttemptGraded($attempt));
            }

            return $attempt->fresh();
        });
    }

    /** @return array<string, mixed> */
    public function result(ExamAttempt $attempt, bool $withAnswers): array
    {
        $exam = $attempt->exam;
        $percent = $attempt->max_score > 0 && $attempt->score !== null ? round($attempt->score * 100 / $attempt->max_score, 1) : null;

        $data = $attempt->toArray() + [
            'percent' => $percent,
            'passed' => $exam->pass_percent !== null && $percent !== null ? $percent >= $exam->pass_percent : null,
        ];

        if ($withAnswers) {
            $data['answers'] = $attempt->answers()->with('question.options')->get()->map(fn (AttemptAnswer $a) => $a->toArray() + [
                'correct_option_id' => $a->question?->options->firstWhere('is_correct', true)?->id,
                'correct_boolean' => $a->question?->correct_boolean,
            ]);
        }

        return $data;
    }
}
