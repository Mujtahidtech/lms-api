<?php

declare(strict_types=1);

namespace App\Domain\Learning\Http\Controllers;

use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\LessonProgress;
use App\Domain\Learning\Services\CourseAccess;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CourseController
{
    public function __construct(private readonly CourseAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Course::query()->with('teacher.user:id,name')->withCount(['lessons', 'enrollments']);

        if ($student = $this->access->student($user)) {
            $this->access->scopeStudentCatalog($query, $student);
        } else {
            Access::requireStaff($user);
            Access::scope($query, $user);
            $query->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('teacher_id'), fn ($q, $id) => $q->where('teacher_id', $id));
        }

        $page = $query
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title_ar', 'like', "%{$s}%")->orWhere('title_en', 'like', "%{$s}%")))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'courses', function (Course $c) use ($student) {
            $row = $c->toArray();
            if ($student ?? null) {
                $row['is_enrolled'] = $this->access->isEnrolled($c, $student);
            }

            return $row;
        });
    }

    public function store(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'courses.manage');
        $data = $this->validated($request, true);

        [$centerId, $teacherId] = Access::ownership($user, $data['teacher_id'] ?? null);
        unset($data['teacher_id']);

        $subscriber = Access::subscriberFor($centerId, $teacherId);
        $count = Course::query()->where($centerId ? 'center_id' : 'teacher_id', $centerId ?? $teacherId)->count();
        $subscriptions->assertWithinLimit($subscriber, 'max_courses', $count);

        $course = Course::create($data + ['center_id' => $centerId, 'teacher_id' => $teacherId, 'status' => 'draft']);
        Audit::log($user, 'course.created', $course);

        return ApiResponse::success(['course' => $course], [], 201);
    }

    public function show(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->access->canView($user, $course), 403, 'This action is unauthorized.');

        $data = $course->load('teacher.user:id,name')->loadCount(['lessons', 'enrollments'])->toArray();
        if ($student = $this->access->student($user)) {
            $enrollment = $this->access->activeEnrollment($course, $student);
            $data['is_enrolled'] = $enrollment !== null;
            $data['enrollment'] = $enrollment;
            $data['progress_percent'] = $this->access->progressPercent($student, $course);
        }

        return ApiResponse::success(['course' => $data]);
    }

    public function update(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $course, 'courses.manage');
        $data = $this->validated($request, false);
        unset($data['teacher_id']);

        $course->update($data);
        Audit::log($user, 'course.updated', $course, ['changes' => array_keys($data)]);

        return ApiResponse::success(['course' => $course->fresh()]);
    }

    public function destroy(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $course, 'courses.manage');
        abort_if($course->enrollments()->where('status', 'active')->exists(), 409, 'Archive the course instead: it has active enrollments.');

        $course->delete();
        Audit::log($user, 'course.deleted', null, ['course_id' => $course->id]);

        return ApiResponse::success(['deleted' => true]);
    }

    public function publish(Request $request, Course $course): JsonResponse
    {
        Access::authorize($request->user(), $course, 'courses.manage');
        $course->update(['status' => 'published', 'published_at' => $course->published_at ?? now()]);

        return ApiResponse::success(['course' => $course->fresh()]);
    }

    public function archive(Request $request, Course $course): JsonResponse
    {
        Access::authorize($request->user(), $course, 'courses.manage');
        $course->update(['status' => 'archived']);

        return ApiResponse::success(['course' => $course->fresh()]);
    }

    /** Units → chapters → lessons, with lock / progress flags for students. */
    public function tree(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->access->canView($user, $course), 403, 'This action is unauthorized.');

        $student = $this->access->student($user);
        // Students only see the parts that are switched on; owners see everything with its is_active flag.
        $activeOnly = fn ($q) => $student ? $q->where('is_active', true) : $q;
        $course->load([
            'units' => $activeOnly,
            'units.chapters' => $activeOnly,
            'units.lessons' => fn ($q) => $activeOnly($q)->withCount('assets'),
        ]);
        $completed = $student ? $this->access->completedLessonIds($student, $course) : [];
        $progress = $student
            ? LessonProgress::query()->where('student_id', $student->id)->whereIn('lesson_id', $course->lessons()->select('id'))->get()->keyBy('lesson_id')
            : collect();

        $lessonRow = function (Lesson $lesson) use ($user, $student, $completed, $progress): array {
            $row = collect($lesson->toArray())->except(['content_ar', 'content_en', 'content'])->all();
            if ($student) {
                $lesson->setRelation('course', $lesson->course ?? Course::find($lesson->course_id));
                $access = $this->access->lessonAccess($user, $lesson);
                $row['is_locked'] = ! $access['allowed'];
                $row['lock_reason'] = $access['code'] ?? null;
                $row['is_completed'] = in_array($lesson->id, $completed, true);
                $row['watched_percentage'] = $progress->get($lesson->id)->watched_percentage ?? 0;
            }

            return $row;
        };

        $units = $course->units->map(function ($unit) use ($lessonRow, $course) {
            $lessons = $unit->lessons->each(fn ($l) => $l->setRelation('course', $course));

            return collect($unit->toArray())->except(['lessons', 'chapters'])->all() + [
                'chapters' => $unit->chapters->map(fn ($chapter) => collect($chapter->toArray())->except('lessons')->all() + [
                    'lessons' => $lessons->where('chapter_id', $chapter->id)->values()->map($lessonRow),
                ])->values(),
                // Lessons of a switched-off chapter are hidden together with it.
                'lessons' => $lessons->whereNull('chapter_id')->values()->map($lessonRow),
            ];
        });

        return ApiResponse::success([
            'course' => collect($course->toArray())->except(['units'])->all(),
            'units' => $units,
            'progress_percent' => $student ? $this->access->progressPercent($student, $course) : null,
        ]);
    }

    public function myCourses(Request $request): JsonResponse
    {
        $student = $this->access->student($request->user());
        abort_unless($student !== null, 403, 'Only students have enrolled courses.');

        $enrollments = $student->enrollments()
            ->with('course.teacher.user:id,name')
            ->latest()
            ->get();

        return ApiResponse::success([
            'enrollments' => $enrollments->map(fn ($e) => $e->toArray() + [
                'is_active' => $e->status === 'active' && ($e->expires_at === null || $e->expires_at->isFuture()),
                'progress_percent' => $e->course ? $this->access->progressPercent($student, $e->course) : 0,
            ]),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        $data = $request->validate([
            'title_ar' => [$req, 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'grade_level_ar' => ['nullable', 'string', 'max:100'],
            'grade_level_en' => ['nullable', 'string', 'max:100'],
            'pricing_type' => [$req, Rule::in(['free', 'monthly', 'full_course'])],
            // On update, price_cents is only required when pricing_type is being changed to a paid type.
            'price_cents' => ['nullable', 'integer', 'min:0', $creating
                ? 'required_unless:pricing_type,free'
                : Rule::requiredIf(fn (): bool => $request->filled('pricing_type') && $request->input('pricing_type') !== 'free')],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'allow_sibling_discount' => ['sometimes', 'boolean'],
            'sibling_discount_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'sequential_lock' => ['sometimes', 'boolean'],
            'teacher_id' => ['nullable', 'string'],
        ]);

        if (array_key_exists('price_cents', $data) && $data['price_cents'] === null) {
            $data['price_cents'] = 0;
        }

        return $data;
    }
}
