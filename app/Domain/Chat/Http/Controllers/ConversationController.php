<?php

declare(strict_types=1);

namespace App\Domain\Chat\Http\Controllers;

use App\Domain\Chat\Events\ConversationRead;
use App\Domain\Chat\Events\MessageDeleted;
use App\Domain\Chat\Events\MessageUpdated;
use App\Domain\Chat\Models\Conversation;
use App\Domain\Chat\Models\ConversationParticipant;
use App\Domain\Chat\Models\Message;
use App\Domain\Chat\Models\MessageAttachment;
use App\Domain\Chat\Services\ChatService;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Team\Models\Group;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ConversationController
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Conversation::query()
            ->where(function ($q) use ($user): void {
                $q->whereIn('id', ConversationParticipant::query()->select('conversation_id')->where('user_id', $user->id));
                if ($user->role === UserRole::Assistant && Access::hasPermission($user, 'chat.reply')) {
                    $q->orWhere(fn ($w) => Access::scope($w, $user));
                }
            })
            ->with(['group:id,name_ar,name_en', 'student.user:id,name,slug', 'teacher.user:id,name'])
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%{$s}%")
                ->orWhereHas('student.user', fn ($u) => $u->where('name', 'like', "%{$s}%"))
                ->orWhereHas('teacher.user', fn ($u) => $u->where('name', 'like', "%{$s}%"))))
            ->orderByDesc('last_message_at')
            ->latest();

        $page = $query->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'conversations', fn (Conversation $c) => $this->present($c, $user));
    }

    public function direct(Request $request): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'string', 'exists:users,id']]);
        $conversation = $this->chat->direct($request->user(), User::query()->findOrFail($data['user_id']));

        return ApiResponse::success(['conversation' => $this->present($conversation->fresh(), $request->user())], [], 201);
    }

    /** Staff: open (and sync) the chat of a group. */
    public function forGroup(Request $request, Group $group): JsonResponse
    {
        $user = $request->user();
        $isMember = $user->role === UserRole::Student && $user->student && $group->students()->where('students.id', $user->student->id)->exists();
        abort_unless($isMember || Access::canManageModel($user, $group), 403, 'This action is unauthorized.');

        $conversation = $this->chat->groupConversation($group);

        return ApiResponse::success(['conversation' => $this->present($conversation, $user)]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);

        return ApiResponse::success([
            'conversation' => $this->present($conversation, $request->user()),
            'participants' => $conversation->participants()->with('user:id,name,role')->get(),
        ]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);
        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        $messages = $conversation->messages()
            ->withTrashed()
            ->with(['user:id,name,role', 'attachments', 'replyTo:id,body,user_id'])
            ->when($request->query('before_id'), fn ($q, $id) => $q->where('id', '<', $id))
            ->orderByDesc('id')
            ->limit($perPage + 1)
            ->get();

        $hasMore = $messages->count() > $perPage;
        $messages = $messages->take($perPage);

        return ApiResponse::success([
            'messages' => $messages->reverse()->values()->map(fn (Message $m) => $this->chat->present($m)),
        ], [
            'has_more' => $hasMore,
            'next_before_id' => $hasMore ? $messages->last()?->id : null,
        ]);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);
        // A switched-off group keeps its history, but only staff can still post in its chat.
        abort_if(
            $conversation->group_id !== null
                && Group::query()->whereKey($conversation->group_id)->where('is_active', false)->exists()
                && ! $this->chat->isModerator($request->user(), $conversation),
            403,
            'This group is turned off for now.',
        );
        $maxKb = config('lms.uploads.max_video_kb');

        $data = $request->validate([
            'type' => ['required', Rule::in(['text', 'image', 'video', 'voice', 'file'])],
            'body' => ['nullable', 'string', 'max:10000', 'required_if:type,text'],
            'attachments' => ['nullable', 'array', 'max:10', 'required_unless:type,text'],
            'attachments.*' => ['file', "max:{$maxKb}"],
            'reply_to_id' => ['nullable', 'string'],
        ]);

        $message = $this->chat->send(
            $request->user(),
            $conversation,
            $data['type'],
            $data['body'] ?? null,
            $request->file('attachments', []),
            $data['reply_to_id'] ?? null,
        );

        return ApiResponse::success(['message' => $this->chat->present($message)], [], 201);
    }

    public function updateMessage(Request $request, Message $message): JsonResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403, 'Only the author can edit this message.');
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $message->update(['body' => $data['body'], 'edited_at' => now()]);
        $payload = $this->chat->present($message->fresh(['user:id,name,role', 'attachments']));
        event(new MessageUpdated('conversation.'.$message->conversation_id, ['message' => $payload]));

        return ApiResponse::success(['message' => $payload]);
    }

    public function deleteMessage(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $message->user_id === $user->id || $this->chat->isModerator($user, $message->conversation),
            403,
            'This action is unauthorized.',
        );

        $message->delete();
        event(new MessageDeleted('conversation.'.$message->conversation_id, ['message_id' => $message->id]));

        return ApiResponse::success(['deleted' => true]);
    }

    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);
        $this->chat->markRead($request->user(), $conversation);
        event(new ConversationRead('conversation.'.$conversation->id, ['user_id' => $request->user()->id, 'read_at' => now()->toISOString()]));

        return ApiResponse::success(['read' => true]);
    }

    public function mute(Request $request, Conversation $conversation, User $user): JsonResponse
    {
        abort_unless($this->chat->isModerator($request->user(), $conversation), 403, 'Only the teacher can mute participants.');
        $data = $request->validate([
            'muted' => ['sometimes', 'boolean'],
            'until' => ['nullable', 'date', 'after:now'],
        ]);

        $participant = ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)->firstOrFail();
        abort_unless($participant->role === 'student', 422, 'Only students can be muted.');

        $muted = $data['muted'] ?? true;
        $participant->update([
            'is_muted' => $muted,
            'muted_until' => $muted && isset($data['until']) ? Carbon::parse($data['until']) : null,
        ]);

        return ApiResponse::success(['participant' => $participant->fresh()]);
    }

    /** Delete a whole conversation with its messages and files (owner teacher/center or supervisor). */
    public function destroy(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->role !== UserRole::Assistant && $this->chat->isModerator($user, $conversation),
            403,
            'This action is unauthorized.',
        );

        $paths = MessageAttachment::query()
            ->whereIn('message_id', Message::withTrashed()->select('id')->where('conversation_id', $conversation->id))
            ->pluck('file_path')
            ->all();
        Storage::disk(config('lms.uploads.disk'))->delete($paths);
        $conversation->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $participants = ConversationParticipant::query()->where('user_id', $user->id)->with('conversation')->get();

        $per = $participants->filter(fn (ConversationParticipant $p) => $p->conversation !== null)->mapWithKeys(fn ($p) => [$p->conversation_id => $this->chat->unreadCount($user, $p->conversation)]);

        return ApiResponse::success(['total' => $per->sum(), 'conversations' => $per->filter()]);
    }

    /** Signed route for chat attachments. */
    public function attachment(MessageAttachment $attachment): StreamedResponse
    {
        $disk = Storage::disk(config('lms.uploads.disk'));
        abort_unless($disk->exists($attachment->file_path), 404);

        return $disk->response($attachment->file_path, $attachment->original_name, [
            'Content-Type' => $attachment->mime ?? 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizeAccess(Request $request, Conversation $conversation): void
    {
        abort_unless($this->chat->canAccess($request->user(), $conversation), 403, 'You are not part of this conversation.');
    }

    /** @return array<string, mixed> */
    private function present(Conversation $conversation, User $viewer): array
    {
        $conversation->loadMissing(['group:id,name_ar,name_en', 'student.user:id,name,slug', 'teacher.user:id,name']);
        $last = $conversation->messages()->with('user:id,name')->latest('id')->first();

        $title = match ($conversation->type) {
            'group' => $conversation->group?->toArray()['name'] ?? $conversation->title,
            default => $viewer->role === UserRole::Student ? $conversation->teacher?->user?->name : $conversation->student?->user?->name,
        };

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $title,
            'group_id' => $conversation->group_id,
            'teacher' => $conversation->teacher?->user ? ['id' => $conversation->teacher->user->id, 'name' => $conversation->teacher->user->name] : null,
            'student' => $conversation->student?->user ? ['id' => $conversation->student->user->id, 'name' => $conversation->student->user->name] : null,
            'last_message' => $last ? ['id' => $last->id, 'type' => $last->type, 'body' => $last->body, 'sender' => $last->user?->name, 'created_at' => $last->created_at?->toISOString()] : null,
            'last_message_at' => $conversation->last_message_at?->toISOString(),
            'unread_count' => $this->chat->unreadCount($viewer, $conversation),
            'can_moderate' => $this->chat->isModerator($viewer, $conversation),
            'channel' => 'private-conversation.'.$conversation->id,
        ];
    }
}
