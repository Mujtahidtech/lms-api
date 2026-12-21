<?php

declare(strict_types=1);

namespace App\Domain\Chat\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Chat\Events\MessageSent;
use App\Domain\Chat\Events\UserInboxUpdated;
use App\Domain\Chat\Jobs\ProcessVideoAttachment;
use App\Domain\Chat\Models\Conversation;
use App\Domain\Chat\Models\ConversationParticipant;
use App\Domain\Chat\Models\Message;
use App\Domain\Engagement\Services\Notifier;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Team\Models\Group;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use App\Support\Access;
use App\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChatService
{
    public function __construct(private readonly Notifier $notifier) {}

    /**
     * Teacher ↔ own student only. An assistant (chat.reply) opens it on behalf of their teacher.
     */
    public function direct(User $actor, User $other): Conversation
    {
        [$teacher, $student] = $this->resolvePair($actor, $other);

        return DB::transaction(function () use ($teacher, $student, $actor): Conversation {
            $conversation = Conversation::query()->firstOrCreate(
                ['type' => 'direct', 'teacher_id' => $teacher->id, 'student_id' => $student->id],
                ['center_id' => $teacher->center_id],
            );

            $this->addParticipant($conversation, $teacher->user_id, 'teacher');
            $this->addParticipant($conversation, $student->user_id, 'student');
            if ($actor->role === UserRole::Assistant) {
                $this->addParticipant($conversation, $actor->id, 'assistant');
            }

            return $conversation;
        });
    }

    /** Create/sync the group chat: the group's teacher (or center owner) + all group students. */
    public function groupConversation(Group $group): Conversation
    {
        return DB::transaction(function () use ($group): Conversation {
            $conversation = Conversation::query()->firstOrCreate(
                ['group_id' => $group->id],
                ['type' => 'group', 'center_id' => $group->center_id, 'teacher_id' => $group->teacher_id, 'title' => $group->name_ar],
            );

            $ownerUserId = $group->teacher_id
                ? Teacher::query()->whereKey($group->teacher_id)->value('user_id')
                : $group->center?->user_id;
            if ($ownerUserId) {
                $this->addParticipant($conversation, $ownerUserId, 'teacher');
            }

            $studentUserIds = $group->students()->pluck('students.user_id')->filter()->all();
            foreach ($studentUserIds as $userId) {
                $this->addParticipant($conversation, $userId, 'student');
            }

            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('role', 'student')
                ->whereNotIn('user_id', $studentUserIds)
                ->delete();

            return $conversation;
        });
    }

    public function syncGroupConversation(GroupMembersChanged $event): void
    {
        $this->groupConversation($event->group);
    }

    public function canAccess(User $user, Conversation $conversation): bool
    {
        if (ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)->exists()) {
            return true;
        }

        return $user->role !== UserRole::Student
            && Access::canManage($user, $conversation->center_id, $conversation->teacher_id, 'chat.reply');
    }

    /** Teacher-side moderators: the owner teacher / center and assistants with chat.reply. */
    public function isModerator(User $user, Conversation $conversation): bool
    {
        return $user->role !== UserRole::Student
            && $user->role !== UserRole::Guardian
            && Access::canManage($user, $conversation->center_id, $conversation->teacher_id, 'chat.reply');
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function send(User $user, Conversation $conversation, string $type, ?string $body, array $files = [], ?string $replyToId = null, ?string $liveSessionId = null): Message
    {
        $participant = ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)->first();
        if (! $participant && $this->isModerator($user, $conversation)) {
            $participant = $this->addParticipant($conversation, $user->id, $user->role === UserRole::Assistant ? 'assistant' : 'teacher');
        }
        abort_unless($participant !== null, 403, 'You are not part of this conversation.');
        abort_if($participant->isMutedNow(), 403, 'You are muted in this conversation.');

        if ($replyToId && ! Message::query()->whereKey($replyToId)->where('conversation_id', $conversation->id)->exists()) {
            throw ValidationException::withMessages(['reply_to_id' => ['The replied message is not in this conversation.']]);
        }

        $message = DB::transaction(function () use ($conversation, $user, $type, $body, $files, $replyToId, $liveSessionId, $participant): Message {
            $message = $conversation->messages()->create([
                'user_id' => $user->id,
                'type' => $type,
                'body' => $body,
                'reply_to_id' => $replyToId,
                'live_session_id' => $liveSessionId,
            ]);

            foreach ($files as $file) {
                $mime = (string) $file->getMimeType();
                $attachment = $message->attachments()->create([
                    'type' => match (true) {
                        str_starts_with($mime, 'image/') => 'image',
                        str_starts_with($mime, 'video/') => 'video',
                        str_starts_with($mime, 'audio/') => 'voice',
                        default => 'file',
                    },
                    'file_path' => FileStorage::put($file, "chat/{$conversation->id}"),
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $mime,
                    'size_bytes' => $file->getSize(),
                ]);

                if ($attachment->type === 'video') {
                    ProcessVideoAttachment::dispatch($attachment->id);
                }
            }

            $conversation->update(['last_message_at' => now()]);
            $participant->update(['last_read_at' => now(), 'last_read_message_id' => $message->id]);

            return $message;
        });

        $message->load(['user:id,name,role', 'attachments', 'replyTo:id,body,user_id']);
        $payload = $this->present($message);

        event(new MessageSent('conversation.'.$conversation->id, ['message' => $payload]));
        $this->fanOut($conversation, $user, $message);

        return $message;
    }

    public function markRead(User $user, Conversation $conversation): void
    {
        ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update([
                'last_read_at' => now(),
                'last_read_message_id' => Message::query()->withTrashed()->where('conversation_id', $conversation->id)->max('id'),
            ]);
    }

    public function unreadCount(User $user, Conversation $conversation): int
    {
        $lastRead = ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)->value('last_read_message_id');

        return Message::query()
            ->where('conversation_id', $conversation->id)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
            ->when($lastRead, fn ($q) => $q->where('id', '>', $lastRead))
            ->count();
    }

    /** @return array<string, mixed> */
    public function present(Message $message): array
    {
        return $message->trashed()
            ? ['id' => $message->id, 'conversation_id' => $message->conversation_id, 'deleted' => true, 'created_at' => $message->created_at?->toISOString()]
            : $message->toArray();
    }

    private function addParticipant(Conversation $conversation, string $userId, string $role): ConversationParticipant
    {
        return ConversationParticipant::query()->firstOrCreate(
            ['conversation_id' => $conversation->id, 'user_id' => $userId],
            ['role' => $role, 'last_read_at' => now()],
        );
    }

    /** Inbox badge for every other participant + in-app notification. */
    private function fanOut(Conversation $conversation, User $sender, Message $message): void
    {
        $others = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', '!=', $sender->id)
            ->with('user')
            ->get();

        $preview = $message->body ? mb_substr($message->body, 0, 80) : '['.$message->type.']';
        foreach ($others as $participant) {
            if (! $participant->user) {
                continue;
            }
            event(new UserInboxUpdated('user.'.$participant->user_id, [
                'conversation_id' => $conversation->id,
                'unread' => $this->unreadCount($participant->user, $conversation),
                'last_message' => ['id' => $message->id, 'preview' => $preview, 'sender' => $sender->name],
            ]));

            if ($conversation->type === 'direct') {
                $this->notifier->send($participant->user, 'new_message', [
                    'title_ar' => "رسالة جديدة من {$sender->name}",
                    'title_en' => "New message from {$sender->name}",
                    'body_ar' => $preview,
                    'body_en' => $preview,
                    'meta' => ['conversation_id' => $conversation->id, 'message_id' => $message->id],
                ]);
            }
        }
    }

    /** @return array{0: Teacher, 1: Student} */
    private function resolvePair(User $actor, User $other): array
    {
        $teacher = null;
        $student = null;

        if ($actor->role === UserRole::Teacher) {
            $teacher = $actor->teacher;
            $student = $other->role === UserRole::Student ? $other->student : null;
        } elseif ($actor->role === UserRole::Assistant) {
            [, $teacherId] = Access::root($actor);
            abort_unless($teacherId !== null && Access::hasPermission($actor, 'chat.reply'), 403, 'Only teacher assistants with chat.reply can open chats.');
            $teacher = Teacher::query()->find($teacherId);
            $student = $other->role === UserRole::Student ? $other->student : null;
        } elseif ($actor->role === UserRole::Student) {
            $student = $actor->student;
            $teacher = $other->role === UserRole::Teacher ? $other->teacher : null;
        }

        if (! $teacher || ! $student) {
            throw ValidationException::withMessages(['user_id' => ['Direct chat is only between a teacher and their own student.']]);
        }

        if ($student->teacher_id !== $teacher->id) {
            throw ValidationException::withMessages(['user_id' => ['This student is not assigned to this teacher.']]);
        }

        return [$teacher, $student];
    }
}
