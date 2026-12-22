<?php

declare(strict_types=1);

use App\Domain\Chat\Events\MessageSent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

test('teacher and own student chat one to one, with attachments, read state and broadcasting', function (): void {
    Storage::fake('local');
    $w = lmsWorld();
    $student = lmsStudentToken($w['s1']);

    $conversation = asToken($student)->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['teacherUserId']])
        ->assertCreated()->json('data.conversation.id');
    // Same pair → same conversation.
    asToken($w['teacherToken'])->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['s1']['user_id']])
        ->assertCreated()->assertJsonPath('data.conversation.id', $conversation);

    // Not this teacher's student / student to student are refused.
    asToken($w['centerTeacherToken'])->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['s1']['user_id']])->assertUnprocessable();
    asToken($student)->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['s2']['user_id']])->assertUnprocessable();

    Event::fake([MessageSent::class]);
    asToken($student)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'أستاذ عندي سؤال'])->assertCreated();
    Event::assertDispatched(MessageSent::class, fn (MessageSent $e) => $e->channelKey === "conversation.{$conversation}");

    $video = asToken($w['teacherToken'])->post("/api/v1/chat/conversations/{$conversation}/messages", [
        'type' => 'video', 'attachments' => [UploadedFile::fake()->create('answer.mp4', 800, 'video/mp4')],
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.message');
    expect($video['attachments'][0]['type'])->toBe('video');
    $this->get($video['attachments'][0]['url'])->assertOk();

    asToken($student)->getJson('/api/v1/chat/unread-count')->assertOk()->assertJsonPath('data.total', 1);
    asToken($student)->getJson("/api/v1/chat/conversations/{$conversation}/messages")->assertOk()->assertJsonCount(2, 'data.messages');
    asToken($student)->postJson("/api/v1/chat/conversations/{$conversation}/read")->assertOk();
    asToken($student)->getJson('/api/v1/chat/unread-count')->assertJsonPath('data.total', 0);

    asToken(lmsStudentToken($w['s2']))->getJson("/api/v1/chat/conversations/{$conversation}/messages")->assertForbidden();
    asToken($w['teacherToken'])->getJson('/api/v1/chat/conversations')->assertOk()->assertJsonPath('meta.total', 1);

    $types = collect(asToken($student)->getJson('/api/v1/notifications')->json('data.notifications'))->pluck('type');
    expect($types)->toContain('new_message');
});

test('group chat follows group members, teacher can mute, assistants with chat.reply can answer', function (): void {
    $w = lmsWorld();
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'مجموعة الشات'])->json('data.group.id');
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s1']['id'], $w['s2']['id']]])->assertOk();

    $conversation = asToken($w['teacherToken'])->getJson("/api/v1/chat/groups/{$group}/conversation")->assertOk()->json('data.conversation.id');
    $s1 = lmsStudentToken($w['s1']);
    $s2 = lmsStudentToken($w['s2']);

    asToken($s1)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'مرحبا'])->assertCreated();
    asToken($w['teacherToken'])->postJson("/api/v1/chat/conversations/{$conversation}/participants/{$w['s1']['user_id']}/mute")->assertOk();
    asToken($s1)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'x'])->assertForbidden();

    asToken($w['teacherToken'])->deleteJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s2']['id']]])->assertOk();
    asToken($s2)->getJson("/api/v1/chat/conversations/{$conversation}")->assertForbidden();

    asToken($w['teacherToken'])->postJson('/api/v1/assistants', [
        'name' => 'Chat Assistant', 'mobile' => '01200000009', 'email' => 'u01200000009@lms.test', 'password' => 'Password123!', 'permissions' => ['chat.reply'],
    ])->assertCreated();
    $assistant = lmsLogin('01200000009');
    asToken($assistant)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'رد المساعد'])->assertCreated();
    $msg = asToken($assistant)->getJson("/api/v1/chat/conversations/{$conversation}/messages")->json('data.messages.0.id');
    asToken($assistant)->deleteJson("/api/v1/chat/messages/{$msg}")->assertOk();
});

test('live session: create for a group, start, join with attendance, end', function (): void {
    $w = lmsWorld();
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'مجموعة البث'])->json('data.group.id');
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s1']['id']]])->assertOk();
    $student = lmsStudentToken($w['s1']);

    $session = asToken($w['teacherToken'])->postJson('/api/v1/live/sessions', ['title_ar' => 'مراجعة ليلة الامتحان', 'group_id' => $group])
        ->assertCreated()->assertJsonPath('data.session.provider', 'jitsi')->json('data.session.id');

    asToken($student)->postJson("/api/v1/live/sessions/{$session}/join")->assertUnprocessable();
    asToken($w['teacherToken'])->postJson("/api/v1/live/sessions/{$session}/start")->assertOk()->assertJsonPath('data.session.status', 'live');

    $join = asToken($student)->postJson("/api/v1/live/sessions/{$session}/join")->assertOk()->json('data.join');
    expect($join['url'])->toContain('meet.jit.si');
    asToken(lmsStudentToken($w['s2']))->postJson("/api/v1/live/sessions/{$session}/join")->assertForbidden();

    asToken($w['teacherToken'])->getJson("/api/v1/live/sessions/{$session}/attendees")->assertOk()->assertJsonCount(1, 'data.attendees');
    asToken($w['teacherToken'])->getJson('/api/v1/attendance?group_id='.$group)->assertOk()->assertJsonPath('data.records.0.status', 'present');

    $types = collect(asToken($student)->getJson('/api/v1/notifications')->json('data.notifications'))->pluck('type');
    expect($types)->toContain('live_session');

    asToken($w['teacherToken'])->postJson("/api/v1/live/sessions/{$session}/end", ['recording_url' => 'https://example.com/rec.mp4'])
        ->assertOk()->assertJsonPath('data.session.status', 'ended');
    asToken($student)->getJson('/api/v1/live/sessions')->assertOk()->assertJsonPath('meta.total', 1);
});

test('live sessions need has_live in the plan', function (): void {
    $w = lmsWorld(['has_live' => false]);
    asToken($w['teacherToken'])->postJson('/api/v1/live/sessions', ['title_en' => 'x'])->assertStatus(402);
});
