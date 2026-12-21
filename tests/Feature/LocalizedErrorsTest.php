<?php

declare(strict_types=1);

// Note: Laravel's test client sends "Accept-Language: en-us" unless told otherwise, so Arabic cases set the header.

test('validation errors are Arabic by default with Arabic field names, and English on request', function (): void {
    $this->withHeader('Accept-Language', '')->postJson('/api/v1/auth/center/register', ['password' => 'short'])
        ->assertUnprocessable()
        ->assertHeader('Content-Language', 'ar')
        ->assertJsonPath('error.code', 'VALIDATION_ERROR')
        ->assertJsonPath('error.message', 'البيانات المرسلة غير صحيحة.')
        ->assertJsonPath('error.errors.name.0', 'حقل الاسم مطلوب.')
        ->assertJsonPath('error.errors.email.0', 'حقل البريد الإلكتروني مطلوب.')
        ->assertJsonPath('error.errors.password.0', 'حقل كلمة المرور يجب أن يكون 8 أحرف على الأقل.');

    $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/center/register', ['password' => 'short'])
        ->assertUnprocessable()
        ->assertHeader('Content-Language', 'en')
        ->assertJsonPath('error.message', 'The given data was invalid.')
        ->assertJsonPath('error.errors.name.0', 'The name field is required.')
        ->assertJsonPath('error.errors.email.0', 'The email field is required.');
});

test('the same error comes back in the language the user chose', function (string $lang, string $login, string $unauth, string $notFound): void {
    $headers = ['Accept-Language' => $lang];

    $this->withHeaders($headers)->postJson('/api/v1/auth/login', ['email' => 'nobody@lms.test', 'password' => 'Password123!'])
        ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_CREDENTIALS')->assertJsonPath('error.message', $login);
    $this->withHeaders($headers)->getJson('/api/v1/auth/me')
        ->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED')->assertJsonPath('error.message', $unauth);
    $this->withHeaders($headers)->getJson('/api/v1/no-such-endpoint')
        ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND')->assertJsonPath('error.message', $notFound);
})->with([
    'no language → Arabic' => ['', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', 'يجب تسجيل الدخول أولًا.', 'العنصر المطلوب غير موجود.'],
    'ar' => ['ar', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', 'يجب تسجيل الدخول أولًا.', 'العنصر المطلوب غير موجود.'],
    'ar-EG' => ['ar-EG,ar;q=0.9', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', 'يجب تسجيل الدخول أولًا.', 'العنصر المطلوب غير موجود.'],
    'en' => ['en', 'These credentials do not match our records.', 'Unauthenticated.', 'Resource not found.'],
    'en-US' => ['en-US,en;q=0.9', 'These credentials do not match our records.', 'Unauthenticated.', 'Resource not found.'],
]);

test('messages with values, business errors and custom field errors are translated too', function (): void {
    $w = lmsWorld(['has_live' => false]);
    $ar = ['Accept-Language' => 'ar'];

    asToken($w['teacherToken'])->withHeaders($ar)->postJson('/api/v1/live/sessions', ['title_en' => 'x'])
        ->assertStatus(402)->assertJsonPath('error.code', 'FEATURE_NOT_IN_PLAN')
        ->assertJsonPath('error.message', 'باقتك لا تشمل هذه الميزة (has_live).');
    asToken($w['teacherToken'])->withHeader('Accept-Language', 'en')->postJson('/api/v1/live/sessions', ['title_en' => 'x'])
        ->assertStatus(402)->assertJsonPath('error.message', 'Your plan does not include this feature (has_live).');

    asToken($w['teacherToken'])->withHeaders($ar)->postJson('/api/v1/wallet/adjust', ['student_id' => $w['s1']['id'], 'type' => 'debit', 'amount_cents' => 900])
        ->assertStatus(402)->assertJsonPath('error.message', 'رصيد المحفظة غير كافٍ.');

    // A rule written in code with ValidationException::withMessages.
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'g', 'max_students' => 1])->json('data.group.id');
    asToken($w['teacherToken'])->withHeaders($ar)->postJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s1']['id'], $w['s2']['id']]])
        ->assertUnprocessable()->assertJsonPath('error.errors.student_ids.0', 'المجموعة لا تتسع لأكثر من 1 طالب.');

    // Pending (view-only) account trying to write.
    $pending = $this->postJson('/api/v1/auth/teacher/register', ['name' => 'P', 'email' => 'p@lms.test', 'password' => 'Password123!'])->json('data.token');
    asToken($pending)->withHeaders($ar)->postJson('/api/v1/groups', ['name_ar' => 'g'])->assertForbidden()
        ->assertJsonPath('error.code', 'ACCOUNT_PENDING_APPROVAL')
        ->assertJsonPath('error.message', 'حسابك في انتظار موافقة المشرف. يمكنك التصفح فقط، والتعديل غير متاح حتى تتم الموافقة.');
    asToken($pending)->withHeader('Accept-Language', 'en')->postJson('/api/v1/groups', ['name_ar' => 'g'])->assertForbidden()
        ->assertJsonPath('error.message', 'Your account is waiting for supervisor approval. You can browse, but changes are disabled until it is approved.');

    // Role middleware, wrong method and the rate limiter.
    asToken($w['teacherToken'])->withHeaders($ar)->getJson('/api/v1/admin/pending-accounts')->assertForbidden()
        ->assertJsonPath('error.message', 'ليس لديك الدور المطلوب لتنفيذ هذا الإجراء.');
    $this->withHeaders($ar)->patchJson('/api/v1/auth/login')->assertStatus(405)->assertJsonPath('error.message', 'هذه الطريقة غير مسموح بها لهذا الرابط.');
});
