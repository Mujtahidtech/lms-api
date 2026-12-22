<?php

declare(strict_types=1);

use App\Models\User;

test('supervisor can list all four non-supervisor roles with filters and directory endpoints', function (): void {
    $adminRes = $this->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])
        ->postJson('/api/v1/auth/mujtahid-admin/register', [
            'name' => 'Supervisor One',
            'email' => 'sup@mujtahid.test',
            'password' => 'Password123!',
        ])->assertCreated();
    $adminToken = $adminRes->json('data.token');

    // Center 1
    $c1 = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'Owner 1',
        'mobile' => '01010000001', 'email' => 'u01010000001@lms.test',
        'password' => 'Password123!',
    ])->assertCreated();
    $c1Id = $c1->json('data.center.id');
    asToken($adminToken)->postJson('/api/v1/admin/accounts/'.$c1->json('data.center.user_id').'/approve')->assertOk();
    $c1Token = $this->postJson('/api/v1/auth/login', ['email' => 'u01010000001@lms.test', 'password' => 'Password123!'])->json('data.token');

    // Center 1 teacher
    $ct1 = asToken($c1Token)->postJson("/api/v1/centers/{$c1Id}/teachers", [
        'name' => 'Center Teacher 1',
        'mobile' => '01010000002', 'email' => 'u01010000002@lms.test',
        'password' => 'Password123!',
        'subject_en' => 'Arabic',
    ])->assertCreated();
    $ct1Id = $ct1->json('data.teacher.id');
    $ct1Token = $this->postJson('/api/v1/auth/login', ['email' => 'u01010000002@lms.test', 'password' => 'Password123!'])->json('data.token');

    // Independent teacher
    $it1 = $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Independent Teacher 1',
        'mobile' => '01010000003', 'email' => 'u01010000003@lms.test',
        'password' => 'Password123!',
        'governorate_en' => 'Alexandria',
        'subject_en' => 'English',
    ])->assertCreated();
    asToken($adminToken)->postJson('/api/v1/admin/accounts/'.$it1->json('data.teacher.user_id').'/approve')->assertOk();
    $it1Id = $it1->json('data.teacher.id');
    $it1Token = $this->postJson('/api/v1/auth/login', ['email' => 'u01010000003@lms.test', 'password' => 'Password123!'])->json('data.token');

    // Students
    $s1 = asToken($c1Token)->postJson('/api/v1/students', [
        'name' => 'Center Student A',
        'parent_mobile' => '01090000001',
        'teacher_id' => $ct1Id,
    ])->assertCreated();

    $s2 = asToken($it1Token)->postJson('/api/v1/students', [
        'name' => 'Indep Student B',
        'parent_mobile' => '01090000002',
    ])->assertCreated();

    // Guardian for s1
    asToken($c1Token)->postJson('/api/v1/guardians', [
        'student_id' => $s1->json('data.student.id'),
        'name' => 'Guardian A',
    ])->assertCreated();

    // 1. All directory users (excludes supervisor: 1 center + 2 teachers + 2 students + 1 guardian = 6)
    $allUsers = asToken($adminToken)->getJson('/api/v1/users');
    $allUsers->assertOk()->assertJsonPath('meta.total', 6);
    $roles = collect($allUsers->json('data.users'))->pluck('role')->all();
    expect($roles)->not->toContain('supervisor');

    // Filter by each role
    asToken($adminToken)->getJson('/api/v1/users?role=center')->assertOk()->assertJsonPath('meta.total', 1);
    asToken($adminToken)->getJson('/api/v1/users?role=teacher')->assertOk()->assertJsonPath('meta.total', 2);
    asToken($adminToken)->getJson('/api/v1/users?role=student')->assertOk()->assertJsonPath('meta.total', 2);
    asToken($adminToken)->getJson('/api/v1/users?role=guardian')->assertOk()->assertJsonPath('meta.total', 1);

    // Non-supervisor cannot access /users or /teachers/independent
    asToken($c1Token)->getJson('/api/v1/users')->assertForbidden();
    asToken($c1Token)->getJson('/api/v1/teachers/independent')->assertForbidden();

    // 2. Center teachers & center students
    asToken($c1Token)->getJson("/api/v1/centers/{$c1Id}/teachers")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.teachers.0.id', $ct1Id);

    asToken($c1Token)->getJson("/api/v1/centers/{$c1Id}/students")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.students.0.user.name', 'Center Student A');

    // 3. Teacher's students (accessible by teacher, owning center, and supervisor; blocked for other teacher)
    asToken($ct1Token)->getJson("/api/v1/teachers/{$ct1Id}/students")
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
    asToken($c1Token)->getJson("/api/v1/teachers/{$ct1Id}/students")
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
    asToken($it1Token)->getJson("/api/v1/teachers/{$ct1Id}/students")
        ->assertForbidden();
    asToken($it1Token)->getJson("/api/v1/teachers/{$it1Id}/students")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.students.0.user.name', 'Indep Student B');

    // 4. Independent teachers endpoint (excludes center teacher)
    asToken($adminToken)->getJson('/api/v1/teachers/independent')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.teachers.0.id', $it1Id)
        ->assertJsonPath('data.teachers.0.is_independent', true);

    // 5. Center-affiliated teachers endpoint (excludes independent teacher)
    asToken($adminToken)->getJson('/api/v1/teachers/centers')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.teachers.0.id', $ct1Id)
        ->assertJsonPath('data.teachers.0.is_independent', false)
        ->assertJsonPath('data.teachers.0.center_id', $c1Id);

    expect(User::where('role', 'supervisor')->count())->toBe(1);
});
