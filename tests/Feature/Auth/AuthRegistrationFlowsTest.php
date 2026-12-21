<?php

declare(strict_types=1);

use App\Models\User;

function createSupervisor(string $email = 'admin@mujtahid.test', string $password = 'Password123!'): array
{
    app('auth')->forgetGuards();
    $response = test()->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])
        ->postJson('/api/v1/auth/mujtahid-admin/register', [
            'name' => 'Super Admin',
            'email' => $email,
            'password' => $password,
        ]);

    $response->assertCreated();

    return [
        'user' => User::findOrFail($response->json('data.user.id')),
        'token' => $response->json('data.token'),
    ];
}

test('mujtahid admin register requires valid admin secret', function (): void {
    $this->postJson('/api/v1/auth/mujtahid-admin/register', [
        'name' => 'Bad Admin',
        'email' => 'bad@mujtahid.test',
        'password' => 'Password123!',
    ])->assertForbidden()
        ->assertJsonPath('error.code', 'INVALID_ADMIN_SECRET');

    $this->withHeaders(['X-Admin-Secret' => 'wrong-secret'])
        ->postJson('/api/v1/auth/mujtahid-admin/register', [
            'name' => 'Bad Admin',
            'email' => 'bad@mujtahid.test',
            'password' => 'Password123!',
        ])->assertForbidden();

    $admin = createSupervisor();

    $this->postJson('/api/v1/auth/login', [
        'login' => $admin['user']->email,
        'password' => 'Password123!',
    ])->assertOk()
        ->assertJsonPath('data.user.role', 'supervisor')
        ->assertJsonStructure(['data' => ['token', 'user']]);
});

test('center registration starts pending with view-only login until supervisor approval', function (): void {
    $admin = createSupervisor();

    $register = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'Al-Nour Center',
        'mobile' => '01011112222',
        'email' => 'center@example.com',
        'password' => 'Password123!',
        'governorate_en' => 'Cairo',
        'approx_teachers_count' => 12,
        'address_en' => 'Nasr City, Cairo',
    ]);

    $register->assertCreated()
        ->assertJsonPath('data.pending_approval', true)
        ->assertJsonPath('data.center.name', 'Al-Nour Center')
        ->assertJsonPath('data.center.owner.status', 'pending');

    // Pending center can log in, but only with view-only access
    $this->postJson('/api/v1/auth/login', [
        'email' => 'center@example.com',
        'password' => 'Password123!',
    ])->assertOk()
        ->assertJsonPath('data.user.status', 'pending')
        ->assertJsonPath('data.user.access', 'view_only');

    $centerUserId = $register->json('data.center.user_id');

    // Supervisor approves
    asToken($admin['token'])
        ->postJson("/api/v1/admin/accounts/{$centerUserId}/approve")
        ->assertOk()
        ->assertJsonPath('data.user.status', 'active');

    // Now center can log in
    $this->postJson('/api/v1/auth/login', [
        'email' => 'center@example.com',
        'password' => 'Password123!',
    ])->assertOk()
        ->assertJsonPath('data.user.role', 'center')
        ->assertJsonPath('data.user.center.name', 'Al-Nour Center');
});

test('independent teacher registration requires approval and rejected accounts cannot login', function (): void {
    $admin = createSupervisor();

    $register = $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Mr. Karim Hassan',
        'mobile' => '01022223333',
        'email' => 'karim@example.com',
        'password' => 'Password123!',
        'governorate_en' => 'Giza',
        'subject_en' => 'Physics',
        'grade_levels_en' => ['grade_10', 'grade_11'],
        'approx_students_count' => 150,
    ]);

    $register->assertCreated()
        ->assertJsonPath('data.pending_approval', true)
        ->assertJsonPath('data.teacher.is_independent', true)
        ->assertJsonPath('data.teacher.subject', 'Physics');

    $teacherUserId = $register->json('data.teacher.user_id');

    $this->postJson('/api/v1/auth/login', [
        'email' => 'karim@example.com',
        'password' => 'Password123!',
    ])->assertOk()
        ->assertJsonPath('data.user.access', 'view_only');

    // Reject flow
    asToken($admin['token'])
        ->postJson("/api/v1/admin/accounts/{$teacherUserId}/reject", [
            'reason' => 'Incomplete verification.',
        ])->assertOk()
        ->assertJsonPath('data.user.status', 'rejected');

    $this->postJson('/api/v1/auth/login', [
        'email' => 'karim@example.com',
        'password' => 'Password123!',
    ])->assertForbidden()
        ->assertJsonPath('error.code', 'ACCOUNT_REJECTED');
});

test('center and independent teacher can create students and guardians with generated slug and password', function (): void {
    $admin = createSupervisor();

    // Create & approve center
    $centerRes = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'Center Admin',
        'mobile' => '01033334444', 'email' => 'u01033334444@lms.test',
        'password' => 'Password123!',
    ])->assertCreated();
    $centerUserId = $centerRes->json('data.center.user_id');
    $centerId = $centerRes->json('data.center.id');

    asToken($admin['token'])->postJson("/api/v1/admin/accounts/{$centerUserId}/approve")->assertOk();
    $centerToken = $this->postJson('/api/v1/auth/login', ['email' => 'u01033334444@lms.test', 'password' => 'Password123!'])->json('data.token');

    // Center adds a teacher inside center
    $centerTeacherRes = asToken($centerToken)
        ->postJson("/api/v1/centers/{$centerId}/teachers", [
            'name' => 'Mrs. Sara Ali',
            'mobile' => '01044445555', 'email' => 'u01044445555@lms.test',
            'password' => 'Password123!',
            'subject_en' => 'Chemistry',
            'grade_levels_en' => ['grade_12'],
        ])->assertCreated();
    $centerTeacherId = $centerTeacherRes->json('data.teacher.id');

    // Create & approve independent teacher
    $indepRes = $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Mr. Tarek Solo',
        'mobile' => '01055556666', 'email' => 'u01055556666@lms.test',
        'password' => 'Password123!',
        'subject_en' => 'Math',
    ])->assertCreated();
    asToken($admin['token'])->postJson('/api/v1/admin/accounts/'.$indepRes->json('data.teacher.user_id').'/approve')->assertOk();
    $indepToken = $this->postJson('/api/v1/auth/login', ['email' => 'u01055556666@lms.test', 'password' => 'Password123!'])->json('data.token');

    // Center CANNOT assign an independent teacher to its student
    asToken($centerToken)->postJson('/api/v1/students', [
        'name' => 'Invalid Student',
        'parent_mobile' => '01099998888',
        'teacher_id' => $indepRes->json('data.teacher.id'),
    ])->assertUnprocessable();

    // Center creates a student with its own teacher
    $studentRes = asToken($centerToken)->postJson('/api/v1/students', [
        'name' => 'Youssef Mohamed',
        'mobile' => '01066667777', 'email' => 'u01066667777@lms.test',
        'parent_mobile' => '01088889999',
        'teacher_id' => $centerTeacherId,
    ]);
    $studentRes->assertCreated()
        ->assertJsonPath('data.student.user.name', 'Youssef Mohamed')
        ->assertJsonPath('data.student.center_id', $centerId)
        ->assertJsonPath('data.student.teacher_id', $centerTeacherId);

    $studentSlug = $studentRes->json('data.credentials.slug');
    $studentPassword = $studentRes->json('data.credentials.password');
    $studentId = $studentRes->json('data.student.id');

    expect($studentSlug)->not->toBeEmpty();
    expect($studentPassword)->not->toBeEmpty();

    // Duplicate student name is rejected
    asToken($indepToken)->postJson('/api/v1/students', [
        'name' => 'Youssef Mohamed',
        'parent_mobile' => '01077776666',
    ])->assertUnprocessable();

    // Student logs in with slug + password
    $studentLogin = $this->postJson('/api/v1/auth/login', [
        'login' => $studentSlug,
        'password' => $studentPassword,
    ]);
    $studentLogin->assertOk()
        ->assertJsonPath('data.user.role', 'student')
        ->assertJsonPath('data.user.slug', $studentSlug);

    // Unrelated independent teacher CANNOT create a guardian for the center's student
    asToken($indepToken)->postJson('/api/v1/guardians', [
        'student_id' => $studentId,
        'name' => 'Mohamed Father',
    ])->assertForbidden();

    // Center creates guardian for that student
    $guardianRes = asToken($centerToken)->postJson('/api/v1/guardians', [
        'student_id' => $studentId,
        'name' => 'Mohamed Father',
    ]);
    $guardianRes->assertCreated()
        ->assertJsonPath('data.guardian.user.name', 'Mohamed Father')
        ->assertJsonPath('data.guardian.students.0.id', $studentId);

    $guardianSlug = $guardianRes->json('data.credentials.slug');
    $guardianPassword = $guardianRes->json('data.credentials.password');

    // Guardian logs in with slug + password
    $this->postJson('/api/v1/auth/login', [
        'login' => $guardianSlug,
        'password' => $guardianPassword,
    ])->assertOk()
        ->assertJsonPath('data.user.role', 'guardian')
        ->assertJsonPath('data.user.guardian.students.0.id', $studentId);

    // Logout revokes the token cleanly
    asToken($centerToken)->postJson('/api/v1/auth/logout')->assertOk();
    asToken($centerToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
});
