<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Listeners;

use App\Domain\Academics\Models\Student;
use App\Domain\Assessments\Events\AssignmentGraded;
use App\Domain\Assessments\Events\ExamAttemptGraded;
use App\Domain\Engagement\Services\Notifier;

final class SendAssessmentNotifications
{
    public function __construct(private readonly Notifier $notifier) {}

    public function handleExam(ExamAttemptGraded $event): void
    {
        $attempt = $event->attempt->loadMissing(['exam', 'student.user']);
        $student = $attempt->student;
        if (! $student) {
            return;
        }

        $percent = $attempt->max_score > 0 ? round(($attempt->score ?? 0) * 100 / $attempt->max_score, 1) : 0;
        $title = $attempt->exam->title_ar;
        $name = $student->user?->name;
        $meta = ['exam_id' => $attempt->exam_id, 'attempt_id' => $attempt->id, 'student_id' => $student->id, 'score' => $attempt->score, 'max_score' => $attempt->max_score, 'percent' => $percent];

        $this->notifier->sendToStudentFamily($student, 'exam_result', [
            'title_ar' => 'نتيجة امتحان',
            'title_en' => 'Exam result',
            'body_ar' => "{$name}: {$attempt->score} من {$attempt->max_score} في {$title} ({$percent}%)",
            'body_en' => "{$name}: {$attempt->score} / {$attempt->max_score} in ".($attempt->exam->title_en ?: $title)." ({$percent}%)",
            'meta' => $meta,
        ]);

        $this->lowScore($student, $percent, $title, $meta);
    }

    public function handleAssignment(AssignmentGraded $event): void
    {
        $submission = $event->submission->loadMissing(['assignment', 'student.user']);
        $student = $submission->student;
        if (! $student) {
            return;
        }

        $max = $submission->assignment->max_score;
        $percent = $max > 0 ? round(($submission->score ?? 0) * 100 / $max, 1) : 0;
        $title = $submission->assignment->title_ar;
        $meta = ['assignment_id' => $submission->assignment_id, 'submission_id' => $submission->id, 'student_id' => $student->id, 'score' => $submission->score, 'percent' => $percent];

        $this->notifier->sendToStudentFamily($student, 'assignment_graded', [
            'title_ar' => 'تم تصحيح الواجب',
            'title_en' => 'Assignment graded',
            'body_ar' => "{$student->user?->name}: {$submission->score} من {$max} في {$title}",
            'body_en' => "{$student->user?->name}: {$submission->score} / {$max} in ".($submission->assignment->title_en ?: $title),
            'meta' => $meta,
        ]);

        $this->lowScore($student, $percent, $title, $meta);
    }

    /** @param  array<string, mixed>  $meta */
    private function lowScore(Student $student, float $percent, string $title, array $meta): void
    {
        foreach ($student->guardians()->with('user')->get() as $guardian) {
            $user = $guardian->user;
            if ($user && $percent < $this->notifier->lowScoreThreshold($user)) {
                $this->notifier->send($user, 'low_score', [
                    'title_ar' => 'تنبيه: درجة منخفضة',
                    'title_en' => 'Low score alert',
                    'body_ar' => "{$student->user?->name} حصل على {$percent}% في {$title}",
                    'body_en' => "{$student->user?->name} scored {$percent}% in {$title}",
                    'meta' => $meta,
                ]);
            }
        }
    }
}
