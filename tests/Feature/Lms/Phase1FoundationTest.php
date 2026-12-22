<?php

declare(strict_types=1);

test('onboarding saves the profile and me shows the subscription', function (): void {
    $w = lmsWorld();

    asToken($w['teacherToken'])->putJson('/api/v1/onboarding/teacher', [
        'subject_en' => 'Mathematics', 'grade_levels_ar' => ['3 ثانوي'], 'student_device_limit' => 2,
    ])->assertOk()->assertJsonPath('data.teacher.subject', 'Mathematics')->assertJsonPath('data.teacher.student_device_limit', 2);

    asToken($w['teacherToken'])->withHeader('Accept-Language', 'en')->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertHeader('Content-Language', 'en')
        ->assertJsonPath('data.user.teacher.subject', 'Mathematics')
        ->assertJsonPath('data.subscription.subscription.status', 'active')
        ->assertJsonPath('data.subscription.features.has_exams', true);

    asToken($w['centerToken'])->putJson('/api/v1/onboarding/center', ['name' => 'Al Nour', 'address_en' => 'Cairo'])
        ->assertOk()->assertJsonPath('data.center.name', 'Al Nour')->assertJsonMissingPath('data.center.name_en');
});

test('student device limit blocks a second device until the teacher removes the first', function (): void {
    $w = lmsWorld();

    $token = lmsStudentToken($w['s1'], 'phone-A');
    $this->postJson('/api/v1/auth/login', ['login' => $w['s1']['slug'], 'password' => $w['s1']['password'], 'device_id' => 'phone-B'])
        ->assertForbidden()->assertJsonPath('error.code', 'DEVICE_LIMIT_REACHED');

    $devices = asToken($w['teacherToken'])->getJson('/api/v1/auth/devices?user_id='.$w['s1']['user_id'])->assertOk()->json('data.devices');
    expect($devices)->toHaveCount(1);

    asToken($w['teacherToken'])->deleteJson('/api/v1/auth/devices/'.$devices[0]['id'])->assertOk();
    asToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();

    lmsStudentToken($w['s1'], 'phone-B');

    // Another teacher cannot see this student's devices.
    asToken($w['centerTeacherToken'])->getJson('/api/v1/auth/devices?user_id='.$w['s1']['user_id'])->assertForbidden();
});
