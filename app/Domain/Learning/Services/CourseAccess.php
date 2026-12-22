<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\LessonProgress;
use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class CourseAccess
{
    public function student(User $user): ?Student
    {
        return $user->role === UserRole::Student ? $user->student : null;
    }

    public function activeEnrollment(Course $course, Student $student): ?Enrollment
    {
        return Enrollment::query()
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    public function isEnrolled(Course $course, Student $student): bool
    {
        return $this->activeEnrollment($course, $student) !== null;
    }

    /** Courses a student may browse: published courses of their teacher / center, or courses they are enrolled in. */
    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopeStudentCatalog(Builder $query, Student $student): Builder
    {
        return $query->where(function ($q) use ($student): void {
            $q->where(function ($w) use ($student): void {
                $w->where('status', 'published')->where(function ($o) use ($student): void {
                    $o->where('teacher_id', $student->teacher_id);
                    if ($student->center_id) {
                        $o->orWhere('center_id', $student->center_id);
                    }
                });
            })->orWhereIn('id', Enrollment::query()->select('course_id')->where('student_id', $student->id)->where('status', 'active'));
        });
    }

    public function canManage(User $user, Course $course, ?string $permission = 'courses.manage'): bool
    {
        return Access::canManageModel($user, $course, $permission);
    }

    public function canView(User $user, Course $course): bool
    {
        if (Access::canManageModel($user, $course)) {
            return true;
        }

        $student = $this->student($user);
        if (! $student) {
            return false;
        }

        if ($this->isEnrolled($course, $student)) {
            return true;
        }

        return $course->isPublished()
            && ($course->teacher_id === $student->teacher_id || ($student->center_id !== null && $course->center_id === $student->center_id));
    }

    /**
     * @return array{allowed: bool, code?: string, message?: string}
     */
    public function lessonAccess(User $user, Lesson $lesson): array
    {
        $course = $lesson->course;
        if (Access::canManageModel($user, $course)) {
            return ['allowed' => true];
        }

        $student = $this->student($user);
        if (! $student || ! $this->canView($user, $course)) {
            return ['allowed' => false, 'code' => 'FORBIDDEN', 'message' => 'You cannot access this lesson.'];
        }

        if (! $this->isLessonActive($lesson)) {
            return ['allowed' => false, 'code' => 'CONTENT_DISABLED', 'message' => 'This lesson is turned off for now.'];
        }

        if (! $lesson->is_free_preview && $course->pricing_type !== 'free' && ! $this->isEnrolled($course, $student)) {
            return ['allowed' => false, 'code' => 'NOT_ENROLLED', 'message' => 'Enroll in this course to open the lesson.'];
        }

        if ($lesson->available_at !== null && $lesson->available_at->isFuture()) {
            return ['allowed' => false, 'code' => 'NOT_AVAILABLE_YET', 'message' => __('This lesson opens at :time.', ['time' => $lesson->available_at->toISOString()])];
        }

        if ($course->sequential_lock && ! $lesson->is_free_preview) {
            $ordered = $this->orderedLessonIds($course);
            $index = array_search($lesson->id, $ordered, true);
            $previous = $index === false ? [] : array_slice($ordered, 0, $index);
            if ($previous !== []) {
                $completed = $this->completedLessonIds($student, $course);
                if (array_diff($previous, $completed) !== []) {
                    return ['allowed' => false, 'code' => 'LESSON_LOCKED', 'message' => 'Complete the previous lessons first.'];
                }
            }
        }

        return ['allowed' => true];
    }

    /** A lesson is visible to students only while it, its unit and its chapter (if any) are switched on. */
    public function isLessonActive(Lesson $lesson): bool
    {
        return $this->activeLessonsQuery()->where('lessons.id', $lesson->id)->exists();
    }

    /**
     * Ordered ids of the lessons students can see (switched-off lessons, units and chapters are skipped).
     *
     * @return list<string>
     */
    public function orderedLessonIds(Course $course): array
    {
        return $this->activeLessonsQuery()
            ->where('lessons.course_id', $course->id)
            ->orderBy('units.sort')
            ->orderByRaw('COALESCE(chapters.sort, -1)')
            ->orderBy('lessons.sort')
            ->orderBy('lessons.id')
            ->pluck('lessons.id')
            ->all();
    }

    /** @return list<string> */
    public function completedLessonIds(Student $student, Course $course): array
    {
        return LessonProgress::query()
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->whereIn('lesson_id', Lesson::query()->select('id')->where('course_id', $course->id))
            ->pluck('lesson_id')
            ->all();
    }

    public function progressPercent(Student $student, Course $course): int
    {
        $active = $this->orderedLessonIds($course);
        if ($active === []) {
            return 0;
        }

        $done = array_intersect($active, $this->completedLessonIds($student, $course));

        return (int) round(count($done) * 100 / count($active));
    }

    private function activeLessonsQuery(): QueryBuilder
    {
        return DB::table('lessons')
            ->join('units', 'units.id', '=', 'lessons.unit_id')
            ->leftJoin('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->where('lessons.is_active', true)
            ->where('units.is_active', true)
            ->where(fn ($q) => $q->whereNull('lessons.chapter_id')->orWhere('chapters.is_active', true));
    }
}
