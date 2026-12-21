<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;

test('assistants act within their permissions and their actions are logged', function (): void {
    $w = lmsWorld();

    $assistant = asToken($w['teacherToken'])->postJson('/api/v1/assistants', [
        'name' => 'Assistant', 'mobile' => '01200000001', 'email' => 'u01200000001@lms.test', 'password' => 'Password123!', 'permissions' => ['groups.manage', 'attendance.take'],
    ])->assertCreated();
    $aToken = lmsLogin('01200000001');

    $group = asToken($aToken)->postJson('/api/v1/groups', ['name_ar' => 'مجموعة السبت', 'max_students' => 30])
        ->assertCreated()->assertJsonPath('data.group.teacher_id', $w['teacherId']);

    asToken($aToken)->postJson('/api/v1/groups/'.$group->json('data.group.id').'/members', ['student_ids' => [$w['s1']['id'], $w['s2']['id']]])
        ->assertOk()->assertJsonPath('data.group.students_count', 2);

    // No students.manage permission.
    asToken($aToken)->putJson('/api/v1/students/'.$w['s1']['id'], ['parent_mobile' => '01111111111'])->assertForbidden();
    // Assistants cannot manage other assistants.
    asToken($aToken)->getJson('/api/v1/assistants')->assertForbidden();

    $logs = asToken($w['teacherToken'])->getJson('/api/v1/assistants/'.$assistant->json('data.assistant.id').'/logs')->assertOk()->json('data.logs');
    expect(collect($logs)->pluck('action'))->toContain('group.created', 'group.members.added');

    // Center teacher cannot add another owner's student to their group.
    $cg = asToken($w['centerTeacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'x'])->assertCreated()->json('data.group.id');
    asToken($w['centerTeacherToken'])->postJson("/api/v1/groups/{$cg}/members", ['student_ids' => [$w['s1']['id']]])->assertUnprocessable();

    // Deactivated assistant loses access.
    asToken($w['teacherToken'])->putJson('/api/v1/assistants/'.$assistant->json('data.assistant.id'), ['is_active' => false])->assertOk();
    $this->postJson('/api/v1/auth/login', ['email' => 'u01200000001@lms.test', 'password' => 'Password123!'])->assertForbidden();
});

test('students CRUD, password reset, import and export', function (): void {
    $w = lmsWorld();

    asToken($w['teacherToken'])->getJson('/api/v1/students?search=One')->assertOk()->assertJsonPath('meta.total', 1);
    asToken($w['centerTeacherToken'])->getJson('/api/v1/students/'.$w['s1']['id'])->assertForbidden();

    asToken($w['teacherToken'])->putJson('/api/v1/students/'.$w['s1']['id'], ['parent_mobile' => '01122223333'])
        ->assertOk()->assertJsonPath('data.student.parent_mobile', '01122223333');

    $reset = asToken($w['teacherToken'])->postJson('/api/v1/students/'.$w['s1']['id'].'/reset-password')->assertOk();
    lmsLogin($w['s1']['slug'], $reset->json('data.credentials.password'), 'd1');

    $csv = "name,parent_mobile,mobile,email,sibling_group_code\nImported A,01133334444,,,\nImported B,bad,,,\nStudent One,01133334445,,,\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    asToken($w['teacherToken'])->post('/api/v1/students/import/preview', ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.total', 3)->assertJsonPath('data.valid', 1);

    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);
    $confirm = asToken($w['teacherToken'])->post('/api/v1/students/import/confirm', ['file' => $file], ['Accept' => 'application/json'])->assertCreated();
    expect($confirm->json('data.created'))->toHaveCount(1)->and($confirm->json('data.skipped'))->toHaveCount(2);

    asToken($w['teacherToken'])->get('/api/v1/students/export?format=xlsx')->assertOk()->assertDownload();
    asToken($w['teacherToken'])->deleteJson('/api/v1/students/'.$w['s2']['id'])->assertOk();
});

test('center can edit and remove its teachers', function (): void {
    $w = lmsWorld();

    asToken($w['centerToken'])->putJson("/api/v1/centers/{$w['centerId']}/teachers/{$w['centerTeacherId']}", ['subject_en' => 'Physics'])
        ->assertOk()->assertJsonPath('data.teacher.subject', 'Physics');
    asToken($w['teacherToken'])->deleteJson("/api/v1/centers/{$w['centerId']}/teachers/{$w['centerTeacherId']}")->assertForbidden();
    asToken($w['centerToken'])->deleteJson("/api/v1/centers/{$w['centerId']}/teachers/{$w['centerTeacherId']}")->assertOk();
});
