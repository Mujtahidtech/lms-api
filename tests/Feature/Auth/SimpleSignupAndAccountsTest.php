<?php

declare(strict_types=1);
use App\Models\User;

test('center and private teacher sign up with only name, email and password; one name field', function (): void {
    $center = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'سنتر النور', 'email' => 'nour@lms.test', 'password' => 'Password123!',
    ])->assertCreated()
        ->assertJsonPath('data.center.name', 'سنتر النور')
        ->assertJsonPath('data.center.owner.mobile', null)
        ->assertJsonMissingPath('data.center.name_ar')
        ->assertJsonMissingPath('data.center.name_en');
    expect($center->json('data.token'))->toBeString();

    $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'أ. كريم', 'email' => 'karim@lms.test', 'password' => 'Password123!',
    ])->assertCreated()
        ->assertJsonPath('data.teacher.subject', null)
        ->assertJsonPath('data.teacher.subject_ar', null)
        ->assertJsonPath('data.teacher.subject_en', null);

    // Email is required; mobile is optional.
    $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/center/register', ['name' => 'X', 'password' => 'Password123!'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email'], 'error.errors')
        ->assertJsonMissingValidationErrors(['mobile'], 'error.errors');
});

test('admins and teachers sign in with email and password', function (): void {
    $this->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])->postJson('/api/v1/auth/mujtahid-admin/register', [
        'name' => 'Admin', 'email' => 'admin@lms.test', 'password' => 'Password123!',
    ])->assertCreated();
    $this->postJson('/api/v1/auth/teacher/register', ['name' => 'T', 'email' => 'T@Lms.test', 'password' => 'Password123!'])->assertCreated();

    $this->postJson('/api/v1/auth/login', ['email' => 'admin@lms.test', 'password' => 'Password123!'])->assertOk()
        ->assertJsonPath('data.user.role', 'supervisor');
    $this->postJson('/api/v1/auth/login', ['email' => 't@lms.test', 'password' => 'Password123!'])->assertOk()
        ->assertJsonPath('data.user.role', 'teacher');
    $this->postJson('/api/v1/auth/login', ['email' => 't@lms.test', 'password' => 'wrong-password'])->assertUnauthorized()
        ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    $this->postJson('/api/v1/auth/login', ['password' => 'Password123!'])->assertUnprocessable();
});

test('admin can suspend, activate, soft-delete and restore any account', function (): void {
    $w = lmsWorld();
    $sup = $w['sup'];
    $teacherUser = $w['teacherUserId'];

    // Suspend: the old token stops working at once and login is refused.
    asToken($sup)->postJson("/api/v1/admin/accounts/{$teacherUser}/suspend")->assertOk()->assertJsonPath('data.user.status', 'suspended');
    asToken($w['teacherToken'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->postJson('/api/v1/auth/login', ['email' => 'indep@lms.test', 'password' => 'Password123!'])->assertForbidden()
        ->assertJsonPath('error.code', 'ACCOUNT_SUSPENDED');

    asToken($sup)->postJson("/api/v1/admin/accounts/{$teacherUser}/activate")->assertOk()->assertJsonPath('data.user.status', 'active');
    $token = lmsLogin('indep@lms.test');

    // Soft delete: locked out, hidden from lists, restorable.
    asToken($sup)->deleteJson("/api/v1/admin/accounts/{$teacherUser}")->assertOk()->assertJsonPath('data.restorable', true);
    asToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->postJson('/api/v1/auth/login', ['email' => 'indep@lms.test', 'password' => 'Password123!'])->assertUnauthorized();
    asToken($sup)->getJson('/api/v1/users?role=teacher')->assertOk()->assertJsonMissing(['id' => $teacherUser]);
    asToken($sup)->getJson('/api/v1/users?trashed=only')->assertOk()->assertJsonPath('data.users.0.id', $teacherUser);
    asToken($sup)->getJson('/api/v1/teachers/'.$w['teacherId'].'/students')->assertNotFound();

    asToken($sup)->postJson("/api/v1/admin/accounts/{$teacherUser}/restore")->assertOk()->assertJsonPath('data.user.deleted_at', null);
    asToken($sup)->postJson("/api/v1/admin/accounts/{$teacherUser}/restore")->assertStatus(409);
    lmsLogin('indep@lms.test');

    // Only the supervisor, and never on their own account.
    asToken($w['centerToken'])->postJson("/api/v1/admin/accounts/{$teacherUser}/suspend")->assertForbidden();
    $supId = asToken($sup)->getJson('/api/v1/auth/me')->json('data.user.id');
    asToken($sup)->deleteJson("/api/v1/admin/accounts/{$supId}")->assertStatus(409);
});

test('optional sign-up fields are saved when sent, for supervisor, center and teacher', function (): void {
    $this->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])->postJson('/api/v1/auth/mujtahid-admin/register', [
        'name' => 'Admin', 'email' => 'opt-admin@lms.test', 'password' => 'Password123!',
        'mobile' => '01147290516', 'governorate_en' => 'Cairo', 'locale' => 'en',
    ])->assertCreated()
        ->assertJsonPath('data.user.mobile', '01147290516')
        ->assertJsonPath('data.user.governorate', 'Cairo')
        ->assertJsonPath('data.user.locale', 'en');

    $this->postJson('/api/v1/auth/center/register', [
        'name' => 'سنتر', 'email' => 'opt-center@lms.test', 'password' => 'Password123!',
        'mobile' => '01147290517', 'governorate_en' => 'Giza', 'locale' => 'ar', 'address_ar' => 'الدقي', 'approx_teachers_count' => 5,
    ])->assertCreated()
        ->assertJsonPath('data.center.owner.mobile', '01147290517')
        ->assertJsonPath('data.center.owner.governorate', 'Giza')
        ->assertJsonPath('data.center.address', 'الدقي')
        ->assertJsonPath('data.center.approx_teachers_count', 5);

    $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'مدرس', 'email' => 'opt-teacher@lms.test', 'password' => 'Password123!',
        'mobile' => '01147290518', 'subject_ar' => 'فيزياء', 'grade_levels_ar' => ['3 ثانوي'], 'approx_students_count' => 40,
    ])->assertCreated()
        ->assertJsonPath('data.teacher.subject', 'فيزياء')
        ->assertJsonPath('data.teacher.grade_levels', ['3 ثانوي'])
        ->assertJsonPath('data.teacher.approx_students_count', 40);

    expect(User::where('email', 'opt-teacher@lms.test')->value('mobile'))->toBe('01147290518');

    // A mobile already used by another account is rejected.
    $this->withHeaders(['X-Admin-Secret' => 'test-admin-secret', 'Accept-Language' => 'en'])->postJson('/api/v1/auth/mujtahid-admin/register', [
        'name' => 'Admin 2', 'email' => 'opt-admin2@lms.test', 'password' => 'Password123!', 'mobile' => '01147290516',
    ])->assertUnprocessable()->assertJsonValidationErrors(['mobile'], 'error.errors');
});
