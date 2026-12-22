<?php

declare(strict_types=1);

use App\Domain\Academics\Actions\CreateGuardianAction;
use App\Domain\Assessments\Models\Exam;
use App\Domain\Assessments\Models\Question;
use App\Domain\Assessments\Models\QuestionBank;
use App\Domain\Assessments\Services\ExamService;
use App\Domain\Chat\Live\JitsiProvider;
use App\Domain\Chat\Live\LiveProvider;
use App\Domain\Chat\Models\ConversationParticipant;
use App\Domain\Chat\Models\LiveSession;
use App\Domain\Chat\Services\ChatService;
use App\Domain\Engagement\Models\NotificationPreference;
use App\Domain\Engagement\Services\Notifier;
use App\Domain\Team\Models\Group;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exam with an MCQ (2 pts), a true/false (2 pts) and optionally an essay (6 pts), open to the teacher's students.
 *
 * @return array{exam: Exam, mcq: Question, tf: Question, essay: ?Question, right: string, wrong: string}
 */
function unitExam(Teacher $teacher, bool $withEssay = true, array $attributes = []): array
{
    $bank = QuestionBank::query()->create(['teacher_id' => $teacher->id, 'title_ar' => 'بنك']);
    $mcq = $bank->questions()->create(['type' => 'mcq', 'body_ar' => '2+2', 'points' => 2]);
    $wrong = $mcq->options()->create(['body_ar' => '3', 'is_correct' => false, 'sort' => 1]);
    $right = $mcq->options()->create(['body_ar' => '4', 'is_correct' => true, 'sort' => 2]);
    $tf = $bank->questions()->create(['type' => 'true_false', 'body_ar' => 'صح', 'points' => 2, 'correct_boolean' => true]);
    $essay = $withEssay ? $bank->questions()->create(['type' => 'essay', 'body_ar' => 'اشرح', 'points' => 6]) : null;

    $exam = Exam::query()->create(array_merge([
        'teacher_id' => $teacher->id, 'title_ar' => 'امتحان', 'duration_minutes' => 30, 'max_attempts' => 1, 'pass_percent' => 50, 'status' => 'published',
    ], $attributes));
    foreach (array_filter([$mcq, $tf, $essay]) as $i => $question) {
        $exam->questions()->attach($question->id, ['id' => (string) Str::ulid(), 'points' => $question->points, 'sort' => $i]);
    }

    return ['exam' => $exam, 'mcq' => $mcq, 'tf' => $tf, 'essay' => $essay, 'right' => $right->id, 'wrong' => $wrong->id];
}

function exams(): ExamService
{
    return app(ExamService::class);
}

describe('Assessments · Exam model', function (): void {
    it('is open only when published and inside its window', function (): void {
        expect((new Exam(['status' => 'published']))->isOpen())->toBeTrue()
            ->and((new Exam(['status' => 'draft']))->isOpen())->toBeFalse()
            ->and((new Exam(['status' => 'published', 'opens_at' => now()->addHour()]))->isOpen())->toBeFalse()
            ->and((new Exam(['status' => 'published', 'closes_at' => now()->subMinute()]))->isOpen())->toBeFalse();
    });
});

describe('Assessments · ExamService', function (): void {
    it('auto-grades objective answers and keeps essays waiting', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $e = unitExam($teacher);

        $attempt = exams()->start($e['exam'], $student);
        expect($attempt->max_score)->toEqual(10.0);

        $attempt = exams()->submit($attempt, [
            ['question_id' => $e['mcq']->id, 'option_id' => $e['right']],
            ['question_id' => $e['tf']->id, 'boolean_answer' => false],
            ['question_id' => $e['essay']->id, 'essay_text' => 'answer'],
            ['question_id' => (string) Str::ulid(), 'option_id' => 'ignored'],
        ]);

        expect($attempt->status)->toBe('submitted')
            ->and($attempt->score)->toEqual(2.0)
            ->and($attempt->answers()->count())->toBe(3);

        $essayAnswer = $attempt->answers()->where('question_id', $e['essay']->id)->firstOrFail();
        $graded = exams()->grade($attempt, [['answer_id' => $essayAnswer->id, 'points_awarded' => 99]], $teacher->user, 'ok');

        expect($graded->status)->toBe('graded')
            ->and($graded->score)->toEqual(8.0); // essay capped at its 6 points
    });

    it('grades straight away when there is no essay', function (): void {
        $teacher = unitTeacher();
        $e = unitExam($teacher, false);
        $attempt = exams()->start($e['exam'], unitStudent($teacher));

        $result = exams()->submit($attempt, [['question_id' => $e['mcq']->id, 'option_id' => $e['wrong']], ['question_id' => $e['tf']->id, 'boolean_answer' => true]]);

        expect($result->status)->toBe('graded')->and($result->score)->toEqual(2.0);
    });

    it('reuses a running attempt and enforces max_attempts', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $e = unitExam($teacher);

        $first = exams()->start($e['exam'], $student);
        expect(exams()->start($e['exam'], $student)->id)->toBe($first->id);

        exams()->submit($first, []);
        expect(fn () => exams()->start($e['exam'], $student))->toThrow(fn (HttpException $ex) => expect($ex->getStatusCode())->toBe(422))
            ->and(fn () => exams()->submit($first->refresh(), []))->toThrow(HttpException::class);
    });

    it('caps the attempt at the exam close time and ignores answers sent too late', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $e = unitExam($teacher, false, ['closes_at' => now()->addMinutes(10)]);

        $attempt = exams()->start($e['exam'], $student);
        expect($attempt->expires_at->timestamp)->toBe($e['exam']->closes_at->timestamp);

        $this->travel(12)->minutes();
        $result = exams()->submit($attempt, [['question_id' => $e['tf']->id, 'boolean_answer' => true]]);
        expect($result->score)->toEqual(0.0)->and($result->status)->toBe('graded');
    });

    it('hides exams from students of other owners and refuses closed exams', function (): void {
        $teacher = unitTeacher();
        $e = unitExam($teacher, false, ['opens_at' => now()->addDay()]);

        expect(exams()->studentCanSee($e['exam'], unitStudent(unitTeacher())))->toBeFalse()
            ->and(fn () => exams()->start($e['exam'], unitStudent(unitTeacher())))->toThrow(fn (HttpException $ex) => expect($ex->getStatusCode())->toBe(403))
            ->and(fn () => exams()->start($e['exam'], unitStudent($teacher)))->toThrow(fn (HttpException $ex) => expect($ex->getStatusCode())->toBe(422));
    });

    it('scopes group exams to group members', function (): void {
        $teacher = unitTeacher();
        $group = Group::query()->create(['teacher_id' => $teacher->id, 'name_ar' => 'g']);
        $member = unitStudent($teacher);
        $group->students()->attach($member->id);
        $e = unitExam($teacher, false, ['group_id' => $group->id]);

        expect(exams()->studentCanSee($e['exam'], $member))->toBeTrue()
            ->and(exams()->studentCanSee($e['exam'], unitStudent($teacher)))->toBeFalse();
    });

    it('does not reveal correct answers on the paper', function (): void {
        $teacher = unitTeacher();
        $e = unitExam($teacher, false);
        $paper = exams()->paperFor(exams()->start($e['exam'], unitStudent($teacher)));

        expect(json_encode($paper))->not->toContain('is_correct')->not->toContain('correct_boolean');
    });
});

describe('Engagement · Notifier', function (): void {
    it('sends in-app by default; other channels are opt-in', function (): void {
        $user = unitStudent(unitTeacher())->user;
        $notifier = app(Notifier::class);

        expect($notifier->channelsFor($user, 'absence'))->toBe(['in_app']);

        NotificationPreference::query()->create(['user_id' => $user->id, 'channel' => 'whatsapp', 'type' => 'absence', 'enabled' => true]);
        NotificationPreference::query()->create(['user_id' => $user->id, 'channel' => 'in_app', 'type' => 'absence', 'enabled' => false]);
        expect($notifier->channelsFor($user, 'absence'))->toBe(['whatsapp']);
    });

    it('stores database notifications for the student and every guardian', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        app(CreateGuardianAction::class)->execute($teacher->user, $student, 'Parent');

        app(Notifier::class)->sendToStudentFamily($student, 'absence', ['title_ar' => 'غياب', 'title_en' => 'Absent', 'body_ar' => 'تغيب اليوم', 'body_en' => 'Absent today']);

        expect($student->user->notifications()->count())->toBe(1)
            ->and($student->guardians()->first()->user->notifications()->first()->type)->toBe('absence');
    });

    it('uses the configured low-score threshold unless the user set one', function (): void {
        $user = unitStudent(unitTeacher())->user;
        $notifier = app(Notifier::class);

        expect($notifier->lowScoreThreshold($user))->toBe((int) config('lms.notifications.default_low_score_threshold'));

        NotificationPreference::query()->create(['user_id' => $user->id, 'channel' => 'in_app', 'type' => 'low_score', 'enabled' => true, 'low_score_threshold' => 70]);
        expect($notifier->lowScoreThreshold($user))->toBe(70);
    });
});

describe('Chat · ChatService', function (): void {
    it('opens one direct chat per teacher and own student', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $chat = app(ChatService::class);

        $a = $chat->direct($student->user, $teacher->user);
        $b = $chat->direct($teacher->user, $student->user);

        expect($a->id)->toBe($b->id)
            ->and($chat->canAccess($student->user, $a))->toBeTrue()
            ->and($chat->isModerator($teacher->user, $a))->toBeTrue()
            ->and($chat->isModerator($student->user, $a))->toBeFalse();
    });

    it('refuses pairs that are not teacher and own student', function (User $actor, User $other): void {
        expect(fn () => app(ChatService::class)->direct($actor, $other))->toThrow(ValidationException::class);
    })->with([
        'student to student' => fn () => (fn ($t) => [unitStudent($t)->user, unitStudent($t)->user])(unitTeacher()),
        'teacher to another teacher\'s student' => fn () => [unitTeacher()->user, unitStudent(unitTeacher())->user],
    ]);

    it('counts unread messages and clears them on read', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $chat = app(ChatService::class);
        $conversation = $chat->direct($student->user, $teacher->user);

        $chat->send($teacher->user, $conversation, 'text', 'one');
        $chat->send($teacher->user, $conversation, 'text', 'two');

        expect($chat->unreadCount($student->user, $conversation))->toBe(2)
            ->and($chat->unreadCount($teacher->user, $conversation))->toBe(0);

        $chat->markRead($student->user, $conversation);
        expect($chat->unreadCount($student->user, $conversation))->toBe(0);

        // Replying also marks everything before the reply as read for the sender.
        $chat->send($teacher->user, $conversation, 'text', 'three');
        $chat->send($student->user, $conversation, 'text', 'reply');
        expect($chat->unreadCount($student->user, $conversation))->toBe(0)
            ->and($chat->unreadCount($teacher->user, $conversation))->toBe(1);
    });

    it('blocks outsiders and muted participants', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $chat = app(ChatService::class);
        $conversation = $chat->direct($student->user, $teacher->user);

        expect(fn () => $chat->send(unitStudent($teacher)->user, $conversation, 'text', 'x'))->toThrow(HttpException::class);

        ConversationParticipant::query()->where('user_id', $student->user_id)->update(['is_muted' => true, 'muted_until' => now()->addHour()]);
        expect(fn () => $chat->send($student->user, $conversation, 'text', 'x'))->toThrow(HttpException::class);

        $this->travel(2)->hours();
        expect($chat->send($student->user, $conversation, 'text', 'back')->body)->toBe('back');
    });

    it('keeps the group chat in step with group members', function (): void {
        $teacher = unitTeacher();
        $group = Group::query()->create(['teacher_id' => $teacher->id, 'name_ar' => 'g']);
        [$a, $b] = [unitStudent($teacher), unitStudent($teacher)];
        $group->students()->attach([$a->id, $b->id]);
        $chat = app(ChatService::class);

        $conversation = $chat->groupConversation($group);
        expect($conversation->participants()->count())->toBe(3);

        $group->students()->detach($b->id);
        $chat->groupConversation($group);
        expect($chat->canAccess($b->user, $conversation))->toBeFalse()
            ->and($chat->canAccess($a->user, $conversation))->toBeTrue();
    });
});

describe('Chat · Live provider', function (): void {
    it('binds Jitsi and builds a join URL with muted media for attendees', function (): void {
        $provider = app(LiveProvider::class);
        $session = new LiveSession(['room_id' => 'room-1', 'title_ar' => 'x', 'provider' => 'jitsi']);
        $user = new User(['name' => 'Ali']);

        expect($provider)->toBeInstanceOf(JitsiProvider::class)
            ->and($provider->createRoom($session))->toStartWith('mujtahid-')
            ->and($provider->joinInfo($session, $user, false)['url'])->toContain('/room-1#')->toContain('startWithAudioMuted=true')
            ->and($provider->joinInfo($session, $user, true)['url'])->toContain('startWithAudioMuted=false');
    });

    it('treats a mute as over once muted_until passes', function (): void {
        expect((new ConversationParticipant(['is_muted' => true, 'muted_until' => now()->subMinute()]))->isMutedNow())->toBeFalse()
            ->and((new ConversationParticipant(['is_muted' => true]))->isMutedNow())->toBeTrue();
    });
});
