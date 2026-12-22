<?php

declare(strict_types=1);

namespace App\Domain\Chat\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Chat\Events\LiveSessionStarted;
use App\Domain\Chat\Live\LiveProvider;
use App\Domain\Chat\Models\Conversation;
use App\Domain\Chat\Models\ConversationParticipant;
use App\Domain\Chat\Models\LiveSession;
use App\Domain\Chat\Models\LiveSessionAttendee;
use App\Domain\Chat\Services\ChatService;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Engagement\Models\AttendanceRecord;
use App\Domain\Engagement\Services\Notifier;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Team\Models\Group;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\Bilingual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class LiveSessionController
{
    public function __construct(
        private readonly LiveProvider $provider,
        private readonly ChatService $chat,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = LiveSession::query()->with(['group:id,name_ar,name_en'])->withCount('attendees');

        if ($user->role === UserRole::Student) {
            $student = $user->student;
            $query->where(function ($q) use ($student, $user): void {
                $q->whereIn('group_id', $student->groups()->select('groups.id'))
                    ->orWhere('student_id', $student->id)
                    ->orWhereIn('course_id', Enrollment::query()->select('course_id')->where('student_id', $student->id)->where('status', 'active'))
                    ->orWhereIn('conversation_id', ConversationParticipant::query()->select('conversation_id')->where('user_id', $user->id));
            });
        } else {
            Access::requireStaff($user);
            Access::scope($query, $user);
        }

        $page = $query
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'scheduled' THEN 1 ELSE 2 END")
            ->latest('scheduled_at')
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'sessions');
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user);
        abort_if($user->role === UserRole::Assistant, 403, 'Only teachers and centers start live sessions.');

        $data = $request->validate([
            'title_ar' => ['required_without:title_en', 'nullable', 'string', 'max:255'],
            'title_en' => ['required_without:title_ar', 'nullable', 'string', 'max:255'],
            'group_id' => ['nullable', 'string', 'exists:groups,id'],
            'conversation_id' => ['nullable', 'string', 'exists:conversations,id'],
            'student_id' => ['nullable', 'string', 'exists:students,id'],
            'course_id' => ['nullable', 'string', 'exists:courses,id'],
            'scheduled_at' => ['nullable', 'date'],
            'teacher_id' => ['nullable', 'string'],
        ]);

        [$centerId, $teacherId] = $this->resolveOwner($user, $data);

        if (! empty($data['student_id']) && empty($data['conversation_id'])) {
            $student = Student::query()->findOrFail($data['student_id']);
            Access::authorize($user, $student);
            if ($student->teacher_id && $teacherId === $student->teacher_id && $user->role === UserRole::Teacher) {
                $data['conversation_id'] = $this->chat->direct($user, $student->user)->id;
            }
        }
        if (! empty($data['group_id']) && empty($data['conversation_id'])) {
            $data['conversation_id'] = $this->chat->groupConversation(Group::query()->findOrFail($data['group_id']))->id;
        }

        $session = new LiveSession(collect($data)->except('teacher_id')->all() + [
            'center_id' => $centerId,
            'teacher_id' => $teacherId,
            'provider' => $this->provider->name(),
            'status' => 'scheduled',
            'created_by' => $user->id,
        ]);
        $session->room_id = $this->provider->createRoom($session);
        $session->save();

        Audit::log($user, 'live.created', $session);

        return ApiResponse::success(['session' => $session], [], 201);
    }

    public function show(Request $request, LiveSession $session): JsonResponse
    {
        abort_unless($this->canJoin($request->user(), $session) || Access::canManageModel($request->user(), $session), 403, 'This action is unauthorized.');

        return ApiResponse::success(['session' => $session->load('group:id,name_ar,name_en')->loadCount('attendees')]);
    }

    public function update(Request $request, LiveSession $session): JsonResponse
    {
        Access::authorize($request->user(), $session);
        abort_if($session->status === 'ended', 422, 'This session has ended.');
        $session->update($request->validate([
            'title_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ]));

        return ApiResponse::success(['session' => $session->fresh()]);
    }

    public function destroy(Request $request, LiveSession $session): JsonResponse
    {
        Access::authorize($request->user(), $session);
        abort_if($session->status === 'live', 422, 'End the session first.');
        $session->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function start(Request $request, LiveSession $session): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $session);
        abort_if($session->status === 'ended', 422, 'This session has ended.');

        $session->update(['status' => 'live', 'started_at' => $session->started_at ?? now()]);

        $payload = ['session' => $session->only(['id', 'title_ar', 'title_en', 'status', 'started_at', 'provider', 'room_id']) + ['title' => Bilingual::resolve($session->title_ar, $session->title_en)]];
        if ($session->conversation_id) {
            $conversation = Conversation::query()->find($session->conversation_id);
            if ($conversation) {
                $this->chat->send($user, $conversation, 'live_invite', Bilingual::resolve($session->title_ar, $session->title_en), [], null, $session->id);
                event(new LiveSessionStarted('conversation.'.$conversation->id, $payload));
            }
        }

        foreach ($this->audience($session) as $member) {
            $this->notifier->send($member, 'live_session', [
                'title_ar' => 'بث مباشر بدأ الآن',
                'title_en' => 'Live session started',
                'body_ar' => $session->title_ar ?: $session->title_en,
                'body_en' => $session->title_en ?: $session->title_ar,
                'meta' => ['live_session_id' => $session->id],
            ]);
        }

        return ApiResponse::success([
            'session' => $session->fresh(),
            'join' => $this->provider->joinInfo($session, $user, true),
        ]);
    }

    public function end(Request $request, LiveSession $session): JsonResponse
    {
        Access::authorize($request->user(), $session);
        $data = $request->validate(['recording_url' => ['nullable', 'url', 'max:2048']]);

        $session->update(['status' => 'ended', 'ended_at' => now(), 'recording_url' => $data['recording_url'] ?? $session->recording_url]);
        LiveSessionAttendee::query()->where('live_session_id', $session->id)->whereNull('left_at')->update(['left_at' => now()]);

        return ApiResponse::success(['session' => $session->fresh()->loadCount('attendees')]);
    }

    public function join(Request $request, LiveSession $session): JsonResponse
    {
        $user = $request->user();
        $moderator = Access::canManageModel($user, $session);
        abort_unless($moderator || $this->canJoin($user, $session), 403, 'You are not invited to this session.');
        abort_unless($moderator || $session->status === 'live', 422, 'The session has not started yet.');

        $attendee = LiveSessionAttendee::query()->firstOrNew(['live_session_id' => $session->id, 'user_id' => $user->id]);
        $attendee->joined_at ??= now();
        $attendee->left_at = null;
        $attendee->join_count = $attendee->exists ? $attendee->join_count + 1 : 1;
        $attendee->save();

        if ($user->role === UserRole::Student && $user->student && ($session->group_id || $session->course_id)) {
            AttendanceRecord::query()->updateOrCreate(
                ['student_id' => $user->student->id, 'live_session_id' => $session->id],
                [
                    'center_id' => $session->center_id,
                    'teacher_id' => $session->teacher_id,
                    'group_id' => $session->group_id,
                    'course_id' => $session->course_id,
                    'date' => now()->toDateString(),
                    'status' => 'present',
                    'note' => 'live session',
                    'recorded_by' => $user->id,
                    'recorded_at' => now(),
                ],
            );
        }

        return ApiResponse::success(['join' => $this->provider->joinInfo($session, $user, $moderator)]);
    }

    public function leave(Request $request, LiveSession $session): JsonResponse
    {
        LiveSessionAttendee::query()->where('live_session_id', $session->id)->where('user_id', $request->user()->id)->update(['left_at' => now()]);

        return ApiResponse::success(['left' => true]);
    }

    public function attendees(Request $request, LiveSession $session): JsonResponse
    {
        Access::authorize($request->user(), $session);

        return ApiResponse::success(['attendees' => $session->attendees()->with('user:id,name,role,slug')->get()]);
    }

    private function canJoin(User $user, LiveSession $session): bool
    {
        if ($user->role !== UserRole::Student || ! $user->student) {
            return false;
        }
        $student = $user->student;

        return ($session->group_id && $student->groups()->where('groups.id', $session->group_id)->exists())
            || ($session->student_id && $session->student_id === $student->id)
            || ($session->course_id && Enrollment::query()->where('course_id', $session->course_id)->where('student_id', $student->id)->where('status', 'active')->exists())
            || ($session->conversation_id && $this->chat->canAccess($user, Conversation::query()->findOrFail($session->conversation_id)));
    }

    /** @return Collection<int, User> */
    private function audience(LiveSession $session): Collection
    {
        $studentIds = collect();
        if ($session->group_id) {
            $studentIds = $studentIds->merge(Group::query()->find($session->group_id)?->students()->pluck('students.id') ?? []);
        }
        if ($session->course_id) {
            $studentIds = $studentIds->merge(Enrollment::query()->where('course_id', $session->course_id)->where('status', 'active')->pluck('student_id'));
        }
        if ($session->student_id) {
            $studentIds->push($session->student_id);
        }

        return User::query()->whereIn('id', Student::query()->whereIn('id', $studentIds->unique())->select('user_id'))->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveOwner(User $user, array $data): array
    {
        if (! empty($data['group_id'])) {
            $group = Group::query()->findOrFail($data['group_id']);
            Access::authorize($user, $group);

            return [$group->center_id, $group->teacher_id ?? Access::root($user)[1]];
        }
        if (! empty($data['course_id'])) {
            $course = Course::query()->findOrFail($data['course_id']);
            Access::authorize($user, $course);

            return [$course->center_id, $course->teacher_id];
        }
        if (! empty($data['conversation_id'])) {
            $conversation = Conversation::query()->findOrFail($data['conversation_id']);
            abort_unless($this->chat->isModerator($user, $conversation), 403, 'This action is unauthorized.');

            return [$conversation->center_id, $conversation->teacher_id];
        }

        return Access::ownership($user, $data['teacher_id'] ?? null, teacherRequired: false);
    }
}
