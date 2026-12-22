<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('student sees the catalog but needs enrollment, order and dates to open lessons', function (): void {
    Storage::fake('local');
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $student = lmsStudentToken($w['s1']);

    asToken($student)->getJson('/api/v1/courses')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.courses.0.is_enrolled', false);
    asToken(lmsStudentToken($w['s2']))->getJson('/api/v1/courses/'.$c['course'])->assertOk();
    asToken($w['centerTeacherToken'])->getJson('/api/v1/courses/'.$c['course'])->assertForbidden();

    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'])->assertForbidden()->assertJsonPath('error.code', 'NOT_ENROLLED');

    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();

    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'])->assertOk()->assertJsonPath('data.navigation.next_id', $c['l2']);
    asToken($student)->getJson('/api/v1/lessons/'.$c['l2'])->assertForbidden()->assertJsonPath('error.code', 'LESSON_LOCKED');

    asToken($student)->postJson('/api/v1/lessons/'.$c['l1'].'/progress', ['watched_percentage' => 95])
        ->assertOk()->assertJsonPath('data.course_progress_percent', 50);
    asToken($student)->getJson('/api/v1/lessons/'.$c['l2'])->assertOk();

    asToken($w['teacherToken'])->putJson('/api/v1/lessons/'.$c['l2'], ['available_at' => now()->addDay()->toISOString()])->assertOk();
    asToken($student)->getJson('/api/v1/lessons/'.$c['l2'])->assertForbidden()->assertJsonPath('error.code', 'NOT_AVAILABLE_YET');

    $tree = asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/tree')->assertOk();
    expect($tree->json('data.units.0.lessons.0.is_completed'))->toBeTrue()
        ->and($tree->json('data.units.0.lessons.1.lock_reason'))->toBe('NOT_AVAILABLE_YET');

    asToken($student)->getJson('/api/v1/my/courses')->assertOk()->assertJsonPath('data.enrollments.0.progress_percent', 50);
});

test('lesson video is served only through a short signed url with a watermark', function (): void {
    Storage::fake('local');
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);

    $asset = asToken($w['teacherToken'])->post('/api/v1/lessons/'.$c['l1'].'/assets', [
        'type' => 'video', 'file' => UploadedFile::fake()->create('intro.mp4', 500, 'video/mp4'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.asset.id');

    asToken(lmsStudentToken($w['s1']))->getJson('/api/v1/lessons/'.$c['l1'].'/assets/'.$asset.'/signed-url')->assertForbidden();

    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $playback = asToken(lmsStudentToken($w['s1'], 'device-1'))->getJson('/api/v1/lessons/'.$c['l1'].'/assets/'.$asset.'/signed-url')
        ->assertOk()->assertJsonPath('data.playback.provider', 'local')->json('data.playback');

    expect($playback['watermark']['text'])->toContain('Student One');

    $this->get($playback['url'])->assertOk();
    $this->get(preg_replace('/signature=[^&]+/', 'signature=bad', $playback['url']))->assertForbidden();
});

test('notes and comments with moderation', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken'], ['pricing_type' => 'free', 'price_cents' => 0, 'sequential_lock' => false]);
    $student = lmsStudentToken($w['s1']);

    asToken($w['teacherToken'])->postJson('/api/v1/lessons/'.$c['l1'].'/notes', ['title_ar' => 'ملخص', 'body_ar' => 'نص'])->assertCreated();
    asToken($student)->postJson('/api/v1/lessons/'.$c['l1'].'/notes', ['title_ar' => 'x', 'body_ar' => 'x'])->assertForbidden();
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'].'/notes')->assertOk()->assertJsonCount(1, 'data.notes');

    $comment = asToken($student)->postJson('/api/v1/lessons/'.$c['l1'].'/comments', ['body' => 'سؤال؟'])->assertCreated()->json('data.comment.id');
    asToken($w['teacherToken'])->postJson('/api/v1/lessons/'.$c['l1'].'/comments', ['body' => 'إجابة', 'parent_id' => $comment])->assertCreated();
    asToken($student)->patchJson("/api/v1/comments/{$comment}", ['is_pinned' => true])->assertOk()->assertJsonPath('data.comment.is_pinned', false);
    asToken($w['teacherToken'])->patchJson("/api/v1/comments/{$comment}", ['is_hidden' => true])->assertOk();

    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'].'/comments')->assertOk()->assertJsonPath('meta.total', 0);
    asToken($w['teacherToken'])->getJson('/api/v1/lessons/'.$c['l1'].'/comments')->assertOk()->assertJsonPath('data.comments.0.replies.0.body', 'إجابة');
});

test('course management is limited to the owner', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);

    asToken($w['centerTeacherToken'])->putJson('/api/v1/courses/'.$c['course'], ['title_ar' => 'hack'])->assertForbidden();
    asToken($w['teacherToken'])->putJson('/api/v1/courses/'.$c['course'], ['description_en' => 'Partial update'])->assertOk();
    asToken($w['teacherToken'])->putJson('/api/v1/courses/'.$c['course'], ['pricing_type' => 'monthly'])->assertUnprocessable();
    asToken($w['teacherToken'])->withHeader('Accept-Language', 'en')->getJson('/api/v1/courses/'.$c['course'])
        ->assertOk()->assertJsonPath('data.course.title', 'Math course');
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    asToken($w['teacherToken'])->deleteJson('/api/v1/courses/'.$c['course'])->assertStatus(409);
    asToken($w['teacherToken'])->postJson('/api/v1/courses/'.$c['course'].'/archive')->assertOk()->assertJsonPath('data.course.status', 'archived');
});
