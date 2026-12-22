<?php

declare(strict_types=1);
use Illuminate\Testing\TestResponse;

function registerPendingTeacher(): TestResponse
{
    return test()->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Pending Teacher', 'mobile' => '01055556666', 'email' => 'u01055556666@lms.test', 'password' => 'Password123!', 'subject_en' => 'Math',
    ])->assertCreated();
}

test('sign-up returns a view-only token straight away', function (): void {
    $register = registerPendingTeacher()
        ->assertJsonPath('data.pending_approval', true)
        ->assertJsonPath('data.access', 'view_only');

    asToken($register->json('data.token'))->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.user.status', 'pending')
        ->assertJsonPath('data.user.access', 'view_only');
});

test('a pending account can read but every write is refused', function (): void {
    $token = registerPendingTeacher()->json('data.token');

    // Reads work.
    asToken($token)->getJson('/api/v1/courses')->assertOk();
    asToken($token)->getJson('/api/v1/students')->assertOk();
    asToken($token)->getJson('/api/v1/subscriptions/current')->assertOk();
    asToken($token)->getJson('/api/v1/plans')->assertOk();

    // Writes are refused with a clear code, before plan or validation checks.
    foreach ([
        ['POST', '/api/v1/courses', ['title_ar' => 'x', 'pricing_type' => 'free']],
        ['POST', '/api/v1/students', ['name' => 'Kid', 'parent_mobile' => '01100000000']],
        ['POST', '/api/v1/groups', ['name_ar' => 'g']],
        ['POST', '/api/v1/question-banks', ['title_ar' => 'b']],
        ['POST', '/api/v1/subscriptions/checkout', []],
        ['POST', '/api/v1/access-codes/generate', []],
    ] as [$method, $uri, $body]) {
        asToken($token)->json($method, $uri, $body)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNT_PENDING_APPROVAL')
            ->assertJsonPath('error.errors.access', 'view_only');
    }

    // Onboarding stays open so the owner can complete the profile while waiting.
    asToken($token)->putJson('/api/v1/onboarding/teacher', ['subject_ar' => 'رياضيات'])->assertOk();
});

test('approval turns the same token into full access; rejection blocks it', function (): void {
    $admin = createSupervisor();
    $register = registerPendingTeacher();
    $token = $register->json('data.token');

    asToken($admin['token'])->postJson('/api/v1/admin/accounts/'.$register->json('data.teacher.user_id').'/approve')->assertOk();
    app('auth')->forgetGuards();

    asToken($token)->getJson('/api/v1/auth/me')->assertJsonPath('data.user.access', 'full');
    asToken($token)->postJson('/api/v1/courses', ['title_ar' => 'x', 'pricing_type' => 'free'])->assertCreated();

    $other = test()->postJson('/api/v1/auth/center/register', [
        'name' => 'Owner', 'mobile' => '01055557777', 'email' => 'u01055557777@lms.test', 'password' => 'Password123!',
    ])->assertCreated();
    asToken($admin['token'])->postJson('/api/v1/admin/accounts/'.$other->json('data.center.user_id').'/reject', ['reason' => 'x'])->assertOk();
    app('auth')->forgetGuards();

    asToken($other->json('data.token'))->getJson('/api/v1/courses')->assertForbidden()->assertJsonPath('error.code', 'ACCOUNT_REJECTED');
    $this->postJson('/api/v1/auth/login', ['email' => 'u01055557777@lms.test', 'password' => 'Password123!'])->assertForbidden()->assertJsonPath('error.code', 'ACCOUNT_REJECTED');
});
