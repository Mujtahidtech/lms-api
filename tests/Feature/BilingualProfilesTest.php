<?php

declare(strict_types=1);

test('center and teacher write their data in Arabic and English; the name stays one field', function (): void {
    $center = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'Al Nour', 'email' => 'bi-center@lms.test', 'password' => 'Password123!',
        'governorate_ar' => 'القاهرة', 'governorate_en' => 'Cairo',
        'address_ar' => 'مدينة نصر', 'address_en' => 'Nasr City',
    ])->assertCreated()
        ->assertJsonPath('data.center.name', 'Al Nour')
        ->assertJsonMissingPath('data.center.name_ar')
        ->assertJsonPath('data.center.address_ar', 'مدينة نصر')
        ->assertJsonPath('data.center.address_en', 'Nasr City')
        ->assertJsonPath('data.center.owner.governorate_ar', 'القاهرة')
        ->assertJsonPath('data.center.owner.governorate_en', 'Cairo');

    $token = $center->json('data.token');

    // The resolved field follows Accept-Language and falls back to the other language.
    $this->withToken($token)->withHeader('Accept-Language', 'ar')->getJson('/api/v1/auth/me')
        ->assertJsonPath('data.user.governorate', 'القاهرة')->assertJsonPath('data.user.center.address', 'مدينة نصر');
    $this->withToken($token)->withHeader('Accept-Language', 'en')->getJson('/api/v1/auth/me')
        ->assertJsonPath('data.user.governorate', 'Cairo')->assertJsonPath('data.user.center.address', 'Nasr City');

    $this->withToken($token)->withHeader('Accept-Language', 'en')->putJson('/api/v1/onboarding/center', [
        'grade_levels_ar' => ['الصف الأول الثانوي'], 'grade_levels_en' => ['Grade 10'], 'address_en' => null,
    ])->assertOk()
        ->assertJsonPath('data.center.grade_levels', ['Grade 10'])
        ->assertJsonPath('data.center.grade_levels_ar', ['الصف الأول الثانوي'])
        ->assertJsonPath('data.center.address_en', null)
        ->assertJsonPath('data.center.address', 'مدينة نصر');

    $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Karim', 'email' => 'bi-teacher@lms.test', 'password' => 'Password123!',
        'subject_ar' => 'فيزياء', 'subject_en' => 'Physics',
        'grade_levels_ar' => ['3 ثانوي'], 'grade_levels_en' => ['Grade 12'],
    ])->assertCreated()
        ->assertJsonPath('data.teacher.subject', 'Physics')
        ->assertJsonPath('data.teacher.subject_ar', 'فيزياء')
        ->assertJsonPath('data.teacher.grade_levels_en', ['Grade 12']);
});

test('every role edits its own data with PUT /auth/me (student, guardian, assistant included)', function (): void {
    $w = lmsWorld();
    $student = lmsStudentToken($w['s1']);

    asToken($student)->withHeader('Accept-Language', 'ar')->putJson('/api/v1/auth/me', [
        'governorate_ar' => 'الجيزة', 'governorate_en' => 'Giza', 'mobile' => '01222223333', 'locale' => 'en',
    ])->assertOk()
        ->assertJsonPath('data.user.governorate', 'الجيزة')
        ->assertJsonPath('data.user.governorate_en', 'Giza')
        ->assertJsonPath('data.user.mobile', '01222223333')
        ->assertJsonPath('data.user.locale', 'en')
        ->assertJsonMissingPath('data.user.name_ar');

    // One name only; name_ar / name_en are not accepted.
    asToken($student)->putJson('/api/v1/auth/me', ['name' => 'يوسف', 'name_en' => 'Youssef'])
        ->assertOk()->assertJsonPath('data.user.name', 'يوسف')->assertJsonMissingPath('data.user.name_en');

    $guardian = asToken($w['teacherToken'])->postJson('/api/v1/guardians', ['student_id' => $w['s1']['id'], 'name' => 'Parent'])->assertCreated();
    $guardianToken = $this->postJson('/api/v1/auth/login', [
        'login' => $guardian->json('data.credentials.slug'), 'password' => $guardian->json('data.credentials.password'),
    ])->assertOk()->json('data.token');
    asToken($guardianToken)->putJson('/api/v1/auth/me', ['governorate_en' => 'Alexandria'])
        ->assertOk()->assertJsonPath('data.user.governorate', 'Alexandria');

    // A mobile already used by someone else is refused.
    asToken($w['teacherToken'])->putJson('/api/v1/auth/me', ['mobile' => '01222223333'])->assertUnprocessable();
});

test('content labels are bilingual too: course and group grade level, question bank subject, live session title', function (): void {
    $w = lmsWorld();
    $t = $w['teacherToken'];

    asToken($t)->withHeader('Accept-Language', 'en')->postJson('/api/v1/courses', [
        'title_ar' => 'فيزياء', 'pricing_type' => 'free', 'grade_level_ar' => '3 ثانوي', 'grade_level_en' => 'Grade 12',
    ])->assertCreated()->assertJsonPath('data.course.grade_level', 'Grade 12')->assertJsonPath('data.course.grade_level_ar', '3 ثانوي');

    asToken($t)->withHeader('Accept-Language', 'ar')->postJson('/api/v1/groups', [
        'name_ar' => 'مجموعة', 'grade_level_ar' => '2 ثانوي', 'grade_level_en' => 'Grade 11',
    ])->assertCreated()->assertJsonPath('data.group.grade_level', '2 ثانوي');

    asToken($t)->withHeader('Accept-Language', 'en')->postJson('/api/v1/question-banks', [
        'title_ar' => 'بنك', 'subject_ar' => 'كهربية', 'subject_en' => 'Electricity',
    ])->assertCreated()->assertJsonPath('data.bank.subject', 'Electricity');

    $session = asToken($t)->withHeader('Accept-Language', 'en')->postJson('/api/v1/live/sessions', [
        'title_ar' => 'مراجعة', 'title_en' => 'Revision',
    ])->assertCreated();
    expect($session->json('data.session.title'))->toBe('Revision')
        ->and($session->json('data.session.title_ar'))->toBe('مراجعة');

    // A live session needs a title in at least one language.
    asToken($t)->postJson('/api/v1/live/sessions', [])->assertUnprocessable();
});
