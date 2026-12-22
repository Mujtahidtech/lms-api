<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

test('attendance alerts guardians and feeds the guardian dashboard', function (): void {
    $w = lmsWorld();
    $guardian = asToken($w['teacherToken'])->postJson('/api/v1/guardians', ['student_id' => $w['s1']['id'], 'name' => 'Parent'])->assertCreated();
    $gToken = lmsLogin($guardian->json('data.credentials.slug'), $guardian->json('data.credentials.password'));
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'مجموعة الأحد'])->json('data.group.id');

    asToken($w['teacherToken'])->postJson('/api/v1/attendance', ['group_id' => $group, 'records' => [
        ['student_id' => $w['s1']['id'], 'status' => 'absent'],
        ['student_id' => $w['s2']['id'], 'status' => 'present'],
    ]])->assertCreated()->assertJsonPath('data.summary.absent', 1);

    // Re-saving the same day updates instead of duplicating, and does not re-alert.
    asToken($w['teacherToken'])->postJson('/api/v1/attendance', ['group_id' => $group, 'records' => [['student_id' => $w['s1']['id'], 'status' => 'absent']]])->assertCreated();
    asToken($w['teacherToken'])->getJson('/api/v1/attendance?group_id='.$group)->assertOk()->assertJsonPath('meta.total', 2);

    $notes = asToken($gToken)->getJson('/api/v1/notifications')->assertOk();
    expect(collect($notes->json('data.notifications'))->where('type', 'absence'))->toHaveCount(1);

    asToken($gToken)->getJson('/api/v1/guardian/dashboard')->assertOk()
        ->assertJsonPath('data.children.0.attendance_last_30_days.absent', 1);
    asToken($gToken)->getJson('/api/v1/guardian/children/'.$w['s1']['id'].'/attendance')->assertOk()->assertJsonPath('data.summary.absent', 1);
    asToken($gToken)->getJson('/api/v1/guardian/children/'.$w['s2']['id'].'/attendance')->assertForbidden();
    asToken($gToken)->getJson('/api/v1/guardian/children/'.$w['s1']['id'].'/payments')->assertOk();
    asToken($gToken)->getJson('/api/v1/guardian/children/'.$w['s1']['id'].'/progress')->assertOk();
    asToken($gToken)->getJson('/api/v1/guardian/children/'.$w['s1']['id'].'/exams')->assertOk();

    asToken($w['centerTeacherToken'])->postJson('/api/v1/attendance', ['group_id' => $group, 'records' => [['student_id' => $w['s1']['id'], 'status' => 'present']]])->assertForbidden();
    asToken($w['teacherToken'])->get('/api/v1/attendance/export')->assertOk()->assertDownload();
});

test('notification read state, preferences and daily expiry notices', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id'], 'expires_at' => now()->addDays(2)->toISOString()])->assertCreated();
    $student = lmsStudentToken($w['s1']);

    asToken($student)->putJson('/api/v1/notifications/preferences', [
        'preferences' => [['channel' => 'whatsapp', 'type' => 'enrollment_expiring', 'enabled' => true]],
        'low_score_threshold' => 60,
    ])->assertOk()->assertJsonPath('data.matrix.enrollment_expiring.whatsapp', true)->assertJsonPath('data.low_score_threshold', 60);

    Artisan::call('lms:daily-notifications');
    Artisan::call('lms:daily-notifications');

    $list = asToken($student)->withHeader('Accept-Language', 'en')->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.unread_count', 1);
    expect($list->json('data.notifications.0.title'))->toBe('Course access ending soon')
        ->and($list->json('data.notifications.0.data.channels'))->toContain('whatsapp');

    asToken($student)->postJson('/api/v1/notifications/'.$list->json('data.notifications.0.id').'/read')->assertOk();
    asToken($student)->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonPath('meta.total', 0);

    // The owner of an expiring subscription is notified too.
    $this->travel(28)->days();
    Artisan::call('lms:daily-notifications');
    $types = collect(asToken($w['teacherToken'])->getJson('/api/v1/notifications')->json('data.notifications'))->pluck('type');
    expect($types)->toContain('subscription_expiring');
});
