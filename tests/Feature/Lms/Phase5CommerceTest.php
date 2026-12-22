<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

test('wallet codes, wallet purchase with sibling discount, and single-use codes', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $s1 = lmsStudentToken($w['s1']);
    $s2 = lmsStudentToken($w['s2']);

    $codes = asToken($w['teacherToken'])->postJson('/api/v1/access-codes/generate', ['target_type' => 'wallet', 'count' => 2, 'amount_cents' => 10000])
        ->assertCreated()->json('data.codes');

    asToken($s1)->postJson('/api/v1/access-codes/redeem', ['code' => strtolower($codes[0]['code'])])
        ->assertOk()->assertJsonPath('data.wallet_balance_cents', 10000);
    asToken($s2)->postJson('/api/v1/access-codes/redeem', ['code' => $codes[0]['code']])->assertUnprocessable();
    asToken($s2)->postJson('/api/v1/access-codes/redeem', ['code' => $codes[1]['code']])->assertOk();

    // Full price for the first sibling.
    asToken($s1)->postJson('/api/v1/courses/'.$c['course'].'/purchase')->assertCreated()
        ->assertJsonPath('data.payment.amount_cents', 10000)->assertJsonPath('data.wallet_balance_cents', 0);

    // 20% sibling discount for the second.
    asToken($s2)->getJson('/api/v1/courses/'.$c['course'].'/quote')->assertOk()->assertJsonPath('data.quote.total_cents', 8000);
    asToken($s2)->postJson('/api/v1/courses/'.$c['course'].'/purchase')->assertCreated()
        ->assertJsonPath('data.payment.discount_cents', 2000)->assertJsonPath('data.wallet_balance_cents', 2000);

    asToken($s1)->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('data.balance_cents', 0)->assertJsonCount(2, 'data.transactions');
    asToken($s1)->getJson('/api/v1/lessons/'.$c['l1'])->assertOk();
});

test('insufficient balance, course codes, cash payment and code ownership', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken'], ['pricing_type' => 'monthly', 'price_cents' => 15000]);
    $s1 = lmsStudentToken($w['s1']);

    asToken($s1)->postJson('/api/v1/courses/'.$c['course'].'/purchase')->assertStatus(402);

    $code = asToken($w['teacherToken'])->postJson('/api/v1/access-codes/generate', [
        'target_type' => 'course', 'count' => 1, 'course_id' => $c['course'], 'duration_days' => 10,
    ])->assertCreated()->json('data.codes.0.code');

    $enrollment = asToken($s1)->postJson('/api/v1/access-codes/redeem', ['code' => $code])->assertOk()->json('data.enrollment');
    expect(substr($enrollment['expires_at'], 0, 10))->toBe(now()->addDays(10)->toDateString());

    // A center-owned code is not valid for the independent teacher's student.
    $cc = lmsCourse($w['centerTeacherToken']);
    $otherCode = asToken($w['centerToken'])->postJson('/api/v1/access-codes/generate', ['target_type' => 'course', 'count' => 1, 'course_id' => $cc['course']])
        ->assertCreated()->json('data.codes.0.code');
    asToken($s1)->postJson('/api/v1/access-codes/redeem', ['code' => $otherCode])->assertUnprocessable();

    // Cash payment extends the running enrollment by 30 days (monthly).
    asToken($w['teacherToken'])->postJson('/api/v1/payments/cash', ['course_id' => $c['course'], 'student_id' => $w['s1']['id'], 'amount_cents' => 15000])
        ->assertCreated()->assertJsonPath('data.payment.method', 'cash');
    asToken($w['teacherToken'])->getJson('/api/v1/payments')->assertOk()->assertJsonPath('data.total_amount_cents', 15000);

    $this->travel(41)->days();
    Artisan::call('enrollments:expire');
    asToken($w['teacherToken'])->getJson('/api/v1/enrollments?course_id='.$c['course'])->assertOk()->assertJsonPath('data.enrollments.0.status', 'expired');

    asToken($w['teacherToken'])->get('/api/v1/access-codes/export?batch_code='.asToken($w['teacherToken'])->getJson('/api/v1/access-codes')->json('data.codes.0.batch_code'))->assertOk()->assertDownload();
});

test('group enrollment and manual wallet adjustment', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'g'])->json('data.group.id');
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s1']['id'], $w['s2']['id']]])->assertOk();

    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'group_id' => $group])->assertCreated()->assertJsonCount(2, 'data.enrollments');

    asToken($w['teacherToken'])->postJson('/api/v1/wallet/adjust', ['student_id' => $w['s1']['id'], 'type' => 'credit', 'amount_cents' => 500])->assertCreated()->assertJsonPath('data.balance_cents', 500);
    asToken($w['teacherToken'])->postJson('/api/v1/wallet/adjust', ['student_id' => $w['s1']['id'], 'type' => 'debit', 'amount_cents' => 900])->assertStatus(402);
    asToken($w['centerToken'])->postJson('/api/v1/wallet/adjust', ['student_id' => $w['s1']['id'], 'type' => 'credit', 'amount_cents' => 1])->assertForbidden();
});
