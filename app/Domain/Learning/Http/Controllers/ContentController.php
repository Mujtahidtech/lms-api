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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                Storage::disk(config('lms.uploads.disk'))->delete($asset->file_path);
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

    // ---------- Assets ----------

    public function storeAsset(Request $request, Lesson $lesson): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        $maxKb = $request->input('type') === 'video' ? config('lms.uploads.max_video_kb') : config('lms.uploads.max_file_kb');

        $data = $request->validate([
            'type' => ['required', Rule::in(['video', 'pdf', 'file', 'image'])],
            'file' => ['nullable', 'file', "max:{$maxKb}", 'required_without_all:external_url,video_id'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'video_provider' => ['nullable', Rule::in(['local', 'youtube', 'bunny', 'vdocipher', 'external'])],
            'video_id' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $attributes = collect($data)->except('file')->all();
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $attributes += [
                'file_path' => $file->store("lessons/{$lesson->id}", config('lms.uploads.disk')),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'video_provider' => $data['type'] === 'video' ? 'local' : ($data['video_provider'] ?? null),
            ];
        }

        $asset = $lesson->assets()->create($attributes);
        Audit::log($request->user(), 'lesson.asset.created', $asset);

        return ApiResponse::success(['asset' => $asset], [], 201);
    }

    public function destroyAsset(Request $request, Lesson $lesson, LessonAsset $asset): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        abort_unless($asset->lesson_id === $lesson->id, 404, 'Resource not found.');

        if ($asset->file_path) {
            Storage::disk(config('lms.uploads.disk'))->delete($asset->file_path);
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

    /** Signed route: streams a local file (supports HTTP range for video seeking). */
    public function stream(Request $request, LessonAsset $asset): StreamedResponse
    {
        abort_unless($asset->file_path !== null, 404);
        $disk = Storage::disk(config('lms.uploads.disk'));
        abort_unless($disk->exists($asset->file_path), 404);

        $headers = [
            'Content-Type' => $asset->mime ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($asset->original_name ?? basename($asset->file_path)).'"',
            'Cache-Control' => 'private, no-store',
            'X-Viewer' => (string) $request->query('viewer'),
        ];

        return $disk->response($asset->file_path, $asset->original_name, $headers);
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
