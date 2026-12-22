<?php

declare(strict_types=1);

namespace App\Domain\Learning\Http\Controllers;

use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\LessonComment;
use App\Domain\Learning\Models\LessonNote;
use App\Domain\Learning\Services\CourseAccess;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lesson notes (staff-authored) and comments / questions (everyone with access). */
final class DiscussionController
{
    public function __construct(private readonly CourseAccess $access) {}

    public function notes(Request $request, Lesson $lesson): JsonResponse
    {
        $this->ensureLessonAccess($request, $lesson);

        return ApiResponse::success(['notes' => $lesson->notes()->latest()->get()]);
    }

    public function storeNote(Request $request, Lesson $lesson): JsonResponse
    {
        Access::authorize($request->user(), $lesson->course, 'courses.manage');
        $data = $request->validate($this->noteRules(true));

        return ApiResponse::success(['note' => $lesson->notes()->create($data + ['author_user_id' => $request->user()->id])], [], 201);
    }

    public function updateNote(Request $request, LessonNote $note): JsonResponse
    {
        Access::authorize($request->user(), Lesson::query()->findOrFail($note->lesson_id)->course, 'courses.manage');
        $note->update($request->validate($this->noteRules(false)));

        return ApiResponse::success(['note' => $note->fresh()]);
    }

    public function destroyNote(Request $request, LessonNote $note): JsonResponse
    {
        Access::authorize($request->user(), Lesson::query()->findOrFail($note->lesson_id)->course, 'courses.manage');
        $note->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function comments(Request $request, Lesson $lesson): JsonResponse
    {
        $this->ensureLessonAccess($request, $lesson);
        $moderator = Access::canManageModel($request->user(), $lesson->course);

        $page = LessonComment::query()
            ->where('lesson_id', $lesson->id)
            ->whereNull('parent_id')
            ->when(! $moderator, fn ($q) => $q->where('is_hidden', false))
            ->with(['user:id,name,role', 'replies' => fn ($q) => $q->when(! $moderator, fn ($w) => $w->where('is_hidden', false))->with('user:id,name,role')->oldest()])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'comments');
    }

    public function storeComment(Request $request, Lesson $lesson): JsonResponse
    {
        $this->ensureLessonAccess($request, $lesson);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'string'],
        ]);

        if (! empty($data['parent_id'])) {
            $parent = LessonComment::query()->whereKey($data['parent_id'])->where('lesson_id', $lesson->id)->firstOrFail();
            $data['parent_id'] = $parent->parent_id ?? $parent->id; // one level of replies
        }

        $comment = $lesson->comments()->create($data + ['user_id' => $request->user()->id]);

        return ApiResponse::success(['comment' => $comment->load('user:id,name,role')], [], 201);
    }

    public function updateComment(Request $request, LessonComment $comment): JsonResponse
    {
        $user = $request->user();
        $isModerator = Access::canManageModel($user, $comment->lesson->course, 'comments.moderate');
        $isAuthor = $comment->user_id === $user->id;
        abort_unless($isModerator || $isAuthor, 403, 'This action is unauthorized.');

        $data = $request->validate([
            'body' => ['sometimes', 'string', 'max:5000'],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);
        if (! $isModerator) {
            unset($data['is_pinned'], $data['is_hidden']);
        }
        if (! $isAuthor) {
            unset($data['body']);
        }

        $comment->update($data);

        return ApiResponse::success(['comment' => $comment->fresh('user:id,name,role')]);
    }

    public function destroyComment(Request $request, LessonComment $comment): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $comment->user_id === $user->id || Access::canManageModel($user, $comment->lesson->course, 'comments.moderate'),
            403,
            'This action is unauthorized.',
        );
        $comment->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    private function ensureLessonAccess(Request $request, Lesson $lesson): void
    {
        $access = $this->access->lessonAccess($request->user(), $lesson);
        abort_unless($access['allowed'], 403, $access['message'] ?? 'This action is unauthorized.');
    }

    /** @return array<string, mixed> */
    private function noteRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'title_ar' => [$req, 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'body_ar' => [$req, 'string'],
            'body_en' => ['nullable', 'string'],
        ];
    }
}
