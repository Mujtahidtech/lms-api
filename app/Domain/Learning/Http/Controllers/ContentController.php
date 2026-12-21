<?php

declare(strict_types=1);

namespace App\Domain\Learning\Http\Controllers;

use App\Domain\Learning\Models\Chapter;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\LessonAsset;
use App\Domain\Learning\Models\LessonProgress;
use App\Domain\Learning\Models\Unit;
use App\Domain\Learning\Services\CourseAccess;
use App\Domain\Learning\Services\MediaUrlService;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Units, chapters, lessons, lesson assets and progress. */
final class ContentController
{
    public function __construct(private readonly CourseAccess $access) {}

    // ---------- Units ----------

    public function units(Request $request, Course $course): JsonResponse
    {
        abort_unless($this->access->canView($request->user(), $course), 403, 'This action is unauthorized.');

        return ApiResponse::success(['units' => $course->units()->withCount('lessons')->get()]);
    }

    public function storeUnit(Request $request, Course $course): JsonResponse
    {
        Access::authorize($request->user(), $course, 'courses.manage');
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['sort'] ??= (int) $course->units()->max('sort') + 1;

        return ApiResponse::success(['unit' => $course->units()->create($data)], [], 201);
    }

    public function updateUnit(Request $request, Unit $unit): JsonResponse
    {
        Access::authorize($request->user(), $unit->course, 'courses.manage');
        $unit->update($request->validate([
            'title_ar' => ['sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'sort' => ['sometimes', 'integer'],
        ]));

        return ApiResponse::success(['unit' => $unit->fresh()]);
    }

    public function destroyUnit(Request $request, Unit $unit): JsonResponse
    {
        Access::authorize($request->user(), $unit->course, 'courses.manage');
        $unit->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    // ---------- Chapters (plan: has_chapters) ----------

    public function chapters(Request $request, Unit $unit): JsonResponse
    {
        abort_unless($this->access->canView($request->user(), $unit->course), 403, 'This action is unauthorized.');

        return ApiResponse::success(['chapters' => $unit->chapters()->withCount('lessons')->get()]);
    }

    public function storeChapter(Request $request, Unit $unit): JsonResponse
    {
        Access::authorize($request->user(), $unit->course, 'courses.manage');
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['sort'] ??= (int) $unit->chapters()->max('sort') + 1;

        return ApiResponse::success(['chapter' => $unit->chapters()->create($data + ['course_id' => $unit->course_id])], [], 201);
    }

    public function updateChapter(Request $request, Chapter $chapter): JsonResponse
    {
        Access::authorize($request->user(), $chapter->course, 'courses.manage');
        $chapter->update($request->validate([
            'title_ar' => ['sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'sort' => ['sometimes', 'integer'],
        ]));

        return ApiResponse::success(['chapter' => $chapter->fresh()]);
    }

    public function destroyChapter(Request $request, Chapter $chapter): JsonResponse
    {
        Access::authorize($request->user(), $chapter->course, 'courses.manage');
        $chapter->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    // ---------- Lessons ----------

    public function storeLesson(Request $request): JsonResponse
    {
        $data = $request->validate($this->lessonRules(true));
        $unit = Unit::query()->findOrFail($data['unit_id']);
        Access::authorize($request->user(), $unit->course, 'courses.manage');

        if (! empty($data['chapter_id']) && ! Chapter::query()->whereKey($data['chapter_id'])->where('unit_id', $unit->id)->exists()) {
            throw ValidationException::withMessages(['chapter_id' => ['The chapter does not belong to this unit.']]);
        }
        $data['sort'] ??= (int) Lesson::query()->where('unit_id', $unit->id)->max('sort') + 1;

        $lesson = Lesson::create($data + ['course_id' => $unit->course_id]);
        Audit::log($request->user(), 'lesson.created', $lesson);

        return ApiResponse::success(['lesson' => $lesson], [], 201);
    }

    /**
     * Lessons of a course in order, optionally for one unit or chapter (?unit_id=, ?chapter_id=, ?type=).
     * Students see only switched-on lessons, each with is_locked / lock_reason / is_completed / watched_percentage.
     */
    public function lessons(Request $request, Course $course): JsonResponse
    {
        $filters = $request->validate([
            'unit_id' => ['nullable', 'string'],
            'chapter_id' => ['nullable', 'string'],
            'type' => ['nullable', 'string', 'max:30'],
        ]);

        return $this->listLessons($request, $course, $filters);
    }

    public function unitLessons(Request $request, Unit $unit): JsonResponse
    {
        return $this->listLessons($request, $unit->course, ['unit_id' => $unit->id]);
    }

    public function chapterLessons(Request $request, Chapter $chapter): JsonResponse
    {
        return $this->listLessons($request, $chapter->unit->course, ['chapter_id' => $chapter->id]);
    }

    /** Files of a lesson with a playback / download link each. Locked lessons are refused like GET lessons/{lesson}. */
    public function assets(Request $request, Lesson $lesson, MediaUrlService $media): JsonResponse
    {
        $user = $request->user();
        $access = $this->access->lessonAccess($user, $lesson);
        if (! $access['allowed']) {
            return ApiResponse::error($access['code'] ?? 'FORBIDDEN', $access['message'] ?? 'Forbidden.', [], 403);
        }

        return ApiResponse::success([
            'assets' => $lesson->assets()->oldest()->get()->map(fn (LessonAsset $asset) => $asset->toArray() + [
                'playback' => $media->playback($asset, $user),
            ]),
        ]);
    }

    public function showLesson(Request $request, Lesson $lesson): JsonResponse
    {
        $user = $request->user();
        $access = $this->access->lessonAccess($user, $lesson);
        if (! $access['allowed']) {
            return ApiResponse::error($access['code'] ?? 'FORBIDDEN', $access['message'] ?? 'Forbidden.', [], 403);
        }

        $student = $this->access->student($user);

        return ApiResponse::success([
            'lesson' => $lesson->load(['assets', 'notes'])->toArray(),
            'progress' => $student ? LessonProgress::query()->where('lesson_id', $lesson->id)->where('student_id', $student->id)->first() : null,
            'navigation' => $this->navigation($lesson),
        ]);
    }

    public function updateLesson(Request $request, Lesson $lesson): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        $data = $request->validate($this->lessonRules(false));
        if (! empty($data['chapter_id']) && ! Chapter::query()->whereKey($data['chapter_id'])->where('unit_id', $lesson->unit_id)->exists()) {
            throw ValidationException::withMessages(['chapter_id' => ['The chapter does not belong to this unit.']]);
        }
        unset($data['unit_id']);
        $lesson->update($data);

        return ApiResponse::success(['lesson' => $lesson->fresh()]);
    }

    public function destroyLesson(Request $request, Lesson $lesson): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        foreach ($lesson->assets as $asset) {
            if ($asset->file_path) {
                FileStorage::delete($asset->file_path);
            }
        }
        $lesson->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function progress(Request $request, Lesson $lesson): JsonResponse
    {
        $user = $request->user();
        $student = $this->access->student($user);
        abort_unless($student !== null, 403, 'Only students record progress.');
        $access = $this->access->lessonAccess($user, $lesson);
        if (! $access['allowed']) {
            return ApiResponse::error($access['code'] ?? 'FORBIDDEN', $access['message'] ?? 'Forbidden.', [], 403);
        }

        $data = $request->validate([
            'watched_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'last_position_seconds' => ['nullable', 'integer', 'min:0'],
            'completed' => ['sometimes', 'boolean'],
        ]);

        $progress = LessonProgress::query()->firstOrNew(['lesson_id' => $lesson->id, 'student_id' => $student->id]);
        $progress->watched_percentage = max($progress->watched_percentage ?? 0, $data['watched_percentage']);
        $progress->last_position_seconds = $data['last_position_seconds'] ?? $progress->last_position_seconds;
        if (($data['completed'] ?? false) || $progress->watched_percentage >= 90) {
            $progress->completed_at ??= now();
        }
        $progress->save();

        return ApiResponse::success([
            'progress' => $progress,
            'course_progress_percent' => $this->access->progressPercent($student, $lesson->course),
        ]);
    }

    /** @param  array<string, mixed>  $filters */
    private function listLessons(Request $request, Course $course, array $filters): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->access->canView($user, $course), 403, 'This action is unauthorized.');
        $student = $this->access->student($user);

        $lessons = $course->lessons()
            ->when($student, fn ($q) => $q->where('is_active', true)
                ->whereHas('unit', fn ($u) => $u->where('is_active', true))
                ->where(fn ($q) => $q->whereNull('chapter_id')->orWhereHas('chapter', fn ($c) => $c->where('is_active', true))))
            ->when($filters['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
            ->when($filters['chapter_id'] ?? null, fn ($q, $id) => $q->where('chapter_id', $id))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->withCount('assets')
            ->orderBy('sort')
            ->get();

        $completed = $student ? $this->access->completedLessonIds($student, $course) : [];
        $progress = $student
            ? LessonProgress::query()->where('student_id', $student->id)->whereIn('lesson_id', $lessons->pluck('id'))->get()->keyBy('lesson_id')
            : collect();

        return ApiResponse::success([
            'course_id' => $course->id,
            'lessons' => $lessons->map(function (Lesson $lesson) use ($user, $student, $course, $completed, $progress): array {
                $row = collect($lesson->toArray())->except(['content_ar', 'content_en', 'content'])->all();
                if ($student) {
                    $access = $this->access->lessonAccess($user, $lesson->setRelation('course', $course));
                    $row['is_locked'] = ! $access['allowed'];
                    $row['lock_reason'] = $access['code'] ?? null;
                    $row['is_completed'] = in_array($lesson->id, $completed, true);
                    $row['watched_percentage'] = $progress->get($lesson->id)->watched_percentage ?? 0;
                }

                return $row;
            })->values(),
        ]);
    }

    // ---------- Assets ----------

    public function storeAsset(Request $request, Lesson $lesson): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        $maxKb = $request->input('type') === 'video' ? config('lms.uploads.max_video_kb') : config('lms.uploads.max_file_kb');

        $data = $request->validate([
            'type' => ['required', Rule::in(['video', 'pdf', 'file', 'image'])],
            'file' => ['nullable', 'file', "max:{$maxKb}", 'required_without_all:external_url,video_id'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'video_provider' => ['nullable', Rule::in(['local', 'r2', 'youtube', 'bunny', 'vdocipher', 'external'])],
            'video_id' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $attributes = collect($data)->except('file')->all();
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $attributes += [
                'file_path' => FileStorage::put($file, "lessons/{$lesson->id}"),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'video_provider' => $data['type'] === 'video' ? (FileStorage::isRemote() ? 'r2' : 'local') : ($data['video_provider'] ?? null),
            ];
        }

        $asset = $lesson->assets()->create($attributes);
        Audit::log($request->user(), 'lesson.asset.created', $asset);

        // The file is private: the uploader gets a short-lived playback link to check it right away.
        // Students get theirs from GET lessons/{lesson}/assets/{asset}/signed-url after the access checks.
        return ApiResponse::success([
            'asset' => $asset,
            'playback' => app(MediaUrlService::class)->playback($asset, $request->user()),
        ], [], 201);
    }

    public function destroyAsset(Request $request, Lesson $lesson, LessonAsset $asset): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        abort_unless($asset->lesson_id === $lesson->id, 404, 'Resource not found.');

        if ($asset->file_path) {
            FileStorage::delete($asset->file_path);
        }
        $asset->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function signedUrl(Request $request, Lesson $lesson, LessonAsset $asset, MediaUrlService $media): JsonResponse
    {
        abort_unless($asset->lesson_id === $lesson->id, 404, 'Resource not found.');
        $access = $this->access->lessonAccess($request->user(), $lesson);
        if (! $access['allowed']) {
            return ApiResponse::error($access['code'] ?? 'FORBIDDEN', $access['message'] ?? 'Forbidden.', [], 403);
        }

        return ApiResponse::success(['playback' => $media->playback($asset, $request->user())]);
    }

    /**
     * Signed route. R2: redirects to a presigned link (R2 serves HTTP range requests for video seeking).
     * Local disk: streams the file.
     */
    public function stream(LessonAsset $asset): Response
    {
        abort_unless($asset->file_path !== null, 404);

        return FileStorage::serve($asset->file_path, $asset->original_name, $asset->mime);
    }

    /** @return array<string, mixed> */
    private function lessonRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'unit_id' => [$creating ? 'required' : 'prohibited', 'string', 'exists:units,id'],
            'chapter_id' => ['nullable', 'string', 'exists:chapters,id'],
            'title_ar' => [$req, 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'type' => [$req, Rule::in(['video', 'pdf', 'word', 'link', 'note'])],
            'content_ar' => ['nullable', 'string'],
            'content_en' => ['nullable', 'string'],
            'available_at' => ['nullable', 'date'],
            'is_free_preview' => ['sometimes', 'boolean'],
            'sort' => ['nullable', 'integer'],
        ];
    }

    /** @return array{previous_id: ?string, next_id: ?string} */
    private function navigation(Lesson $lesson): array
    {
        $ordered = $this->access->orderedLessonIds($lesson->course);
        $i = array_search($lesson->id, $ordered, true);

        return [
            'previous_id' => $i !== false && $i > 0 ? $ordered[$i - 1] : null,
            'next_id' => $i !== false ? ($ordered[$i + 1] ?? null) : null,
        ];
    }
}
