<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;

test('switching off a lesson or a unit hides it from students but not from the teacher', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken'], ['sequential_lock' => false]);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $student = lmsStudentToken($w['s1']);

    asToken($w['teacherToken'])->postJson("/api/v1/lessons/{$c['l1']}/disable")->assertOk()->assertJsonPath('data.is_active', false);
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'])->assertForbidden()->assertJsonPath('error.code', 'CONTENT_DISABLED');
    asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/tree')->assertOk()->assertJsonCount(1, 'data.units.0.lessons');
    asToken($w['teacherToken'])->getJson('/api/v1/courses/'.$c['course'].'/tree')->assertOk()->assertJsonCount(2, 'data.units.0.lessons');

    asToken($w['teacherToken'])->postJson("/api/v1/lessons/{$c['l1']}/enable")->assertOk()->assertJsonPath('data.is_active', true);
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'])->assertOk();

    asToken($w['teacherToken'])->postJson("/api/v1/units/{$c['unit']}/disable")->assertOk();
    asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/tree')->assertOk()->assertJsonCount(0, 'data.units');
    asToken($student)->getJson('/api/v1/lessons/'.$c['l2'])->assertForbidden()->assertJsonPath('error.code', 'CONTENT_DISABLED');

    // Only the owner can flip the switch; unknown types do not exist.
    asToken($w['centerToken'])->postJson("/api/v1/units/{$c['unit']}/enable")->assertForbidden();
    asToken($student)->postJson("/api/v1/units/{$c['unit']}/enable")->assertForbidden();
    asToken($w['teacherToken'])->postJson("/api/v1/payments/{$c['unit']}/disable")->assertNotFound();
});

test('plans, groups, assignments, question banks and assistants can be switched off and back on', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $student = lmsStudentToken($w['s1']);

    // Plans: supervisor only; a switched-off plan disappears from the public list.
    asToken($w['teacherToken'])->postJson("/api/v1/plans/{$w['planId']}/disable")->assertForbidden();
    asToken($w['sup'])->postJson("/api/v1/plans/{$w['planId']}/disable")->assertOk();
    $this->getJson('/api/v1/plans')->assertOk()->assertJsonMissing(['id' => $w['planId']]);
    asToken($w['sup'])->postJson("/api/v1/plans/{$w['planId']}/enable")->assertOk();

    // Group: students cannot post in its chat while it is off; the teacher still can.
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'مجموعة'])->json('data.group.id');
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/members", ['student_ids' => [$w['s1']['id']]])->assertOk();
    $conversation = asToken($w['teacherToken'])->getJson("/api/v1/chat/groups/{$group}/conversation")->json('data.conversation.id');
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/disable")->assertOk();
    asToken($student)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'x'])->assertForbidden();
    asToken($w['teacherToken'])->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'تنبيه'])->assertCreated();
    asToken($w['teacherToken'])->postJson("/api/v1/groups/{$group}/enable")->assertOk();
    asToken($student)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'x'])->assertCreated();

    // Assignment: hidden from the student's list and closed for submission while off.
    $assignment = asToken($w['teacherToken'])->postJson('/api/v1/assignments', ['course_id' => $c['course'], 'title_ar' => 'واجب', 'max_score' => 10])->json('data.assignment.id');
    asToken($w['teacherToken'])->postJson("/api/v1/assignments/{$assignment}/disable")->assertOk();
    asToken($student)->getJson('/api/v1/assignments')->assertOk()->assertJsonPath('meta.total', 0);
    asToken($student)->getJson("/api/v1/assignments/{$assignment}")->assertForbidden();
    asToken($w['teacherToken'])->postJson("/api/v1/assignments/{$assignment}/enable")->assertOk();
    asToken($student)->getJson('/api/v1/assignments')->assertOk()->assertJsonPath('meta.total', 1);

    // Question bank: its questions cannot be added to exams while off.
    $bank = asToken($w['teacherToken'])->postJson('/api/v1/question-banks', ['title_ar' => 'بنك'])->json('data.bank.id');
    $question = asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/questions", [
        'type' => 'true_false', 'body_ar' => 'صح؟', 'points' => 1, 'correct_boolean' => true,
    ])->json('data.question.id');
    $exam = asToken($w['teacherToken'])->postJson('/api/v1/exams', ['title_ar' => 'امتحان', 'duration_minutes' => 10, 'course_id' => $c['course']])->json('data.exam.id');
    asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/disable")->assertOk();
    asToken($w['teacherToken'])->postJson("/api/v1/exams/{$exam}/questions", ['questions' => [['question_id' => $question]]])->assertUnprocessable();
    asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/enable")->assertOk();
    asToken($w['teacherToken'])->postJson("/api/v1/exams/{$exam}/questions", ['questions' => [['question_id' => $question]]])->assertOk();

    // Assistant: switched off means no access to the owner's data.
    $assistant = asToken($w['teacherToken'])->postJson('/api/v1/assistants', [
        'name' => 'مساعد', 'email' => 'helper@lms.test', 'password' => 'Password123!', 'permissions' => ['groups.manage'],
    ])->json('data.assistant.id');
    $aToken = lmsLogin('helper@lms.test');
    asToken($w['teacherToken'])->postJson("/api/v1/assistants/{$assistant}/disable")->assertOk();
    asToken($aToken)->postJson('/api/v1/groups', ['name_ar' => 'x'])->assertForbidden();
    asToken($w['teacherToken'])->postJson("/api/v1/assistants/{$assistant}/enable")->assertOk();
    asToken($aToken)->postJson('/api/v1/groups', ['name_ar' => 'x'])->assertCreated();
});

test('attendance records can be edited and deleted', function (): void {
    $w = lmsWorld();
    $group = asToken($w['teacherToken'])->postJson('/api/v1/groups', ['name_ar' => 'g'])->json('data.group.id');
    asToken($w['teacherToken'])->postJson('/api/v1/attendance', ['group_id' => $group, 'records' => [['student_id' => $w['s1']['id'], 'status' => 'absent']]])->assertCreated();
    $record = asToken($w['teacherToken'])->getJson('/api/v1/attendance?group_id='.$group)->json('data.records.0.id');

    asToken($w['centerTeacherToken'])->putJson("/api/v1/attendance/{$record}", ['status' => 'present'])->assertForbidden();
    asToken($w['teacherToken'])->putJson("/api/v1/attendance/{$record}", ['status' => 'excused', 'note' => 'عذر طبي'])->assertOk()
        ->assertJsonPath('data.record.status', 'excused');
    asToken($w['teacherToken'])->deleteJson("/api/v1/attendance/{$record}")->assertOk();
    asToken($w['teacherToken'])->getJson('/api/v1/attendance?group_id='.$group)->assertOk()->assertJsonPath('meta.total', 0);
});

test('guardians can be listed, unlinked from a child and deleted', function (): void {
    $w = lmsWorld();
    $created = asToken($w['teacherToken'])->postJson('/api/v1/guardians', ['student_id' => $w['s1']['id'], 'name' => 'ولي أمر'])->assertCreated();
    $guardian = $created->json('data.guardian.id');
    $gToken = lmsLogin($created->json('data.credentials.slug'), $created->json('data.credentials.password'));

    asToken($w['teacherToken'])->getJson('/api/v1/guardians')->assertOk()->assertJsonPath('meta.total', 1);
    asToken($w['centerToken'])->getJson('/api/v1/guardians')->assertOk()->assertJsonPath('meta.total', 0);
    asToken($w['centerToken'])->deleteJson("/api/v1/guardians/{$guardian}")->assertForbidden();

    asToken($w['teacherToken'])->deleteJson("/api/v1/guardians/{$guardian}/students/{$w['s1']['id']}")->assertOk();
    asToken($gToken)->getJson("/api/v1/guardian/children/{$w['s1']['id']}/progress")->assertForbidden();

    asToken($w['sup'])->deleteJson("/api/v1/guardians/{$guardian}")->assertOk();
    asToken($gToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('a conversation, an exam attempt and an assignment submission can be deleted', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $student = lmsStudentToken($w['s1']);

    $conversation = asToken($student)->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['teacherUserId']])->json('data.conversation.id');
    asToken($student)->postJson("/api/v1/chat/conversations/{$conversation}/messages", ['type' => 'text', 'body' => 'سؤال'])->assertCreated();
    asToken($student)->deleteJson("/api/v1/chat/conversations/{$conversation}")->assertForbidden();
    asToken($w['teacherToken'])->deleteJson("/api/v1/chat/conversations/{$conversation}")->assertOk();
    asToken($student)->getJson("/api/v1/chat/conversations/{$conversation}")->assertNotFound();

    $exam = asToken($w['teacherToken'])->postJson('/api/v1/exams', [
        'title_ar' => 'امتحان', 'duration_minutes' => 10, 'course_id' => $c['course'], 'status' => 'published', 'max_attempts' => 1,
    ])->json('data.exam.id');
    $attempt = asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertCreated()->json('data.attempt.id');
    asToken($student)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => []])->assertOk();
    asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertUnprocessable();
    asToken($w['teacherToken'])->deleteJson("/api/v1/attempts/{$attempt}")->assertOk();
    asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertCreated();

    $assignment = asToken($w['teacherToken'])->postJson('/api/v1/assignments', ['course_id' => $c['course'], 'title_ar' => 'واجب', 'max_score' => 10])->json('data.assignment.id');
    $submission = asToken($student)->post("/api/v1/assignments/{$assignment}/submit", [
        'file' => UploadedFile::fake()->create('hw.pdf', 10, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.submission.id');
    asToken($w['teacherToken'])->postJson("/api/v1/assignments/submissions/{$submission}/grade", ['score' => 5])->assertOk();
    asToken($w['teacherToken'])->deleteJson("/api/v1/assignments/submissions/{$submission}")->assertOk();
    asToken($student)->post("/api/v1/assignments/{$assignment}/submit", ['notes' => 'تاني'], ['Accept' => 'application/json'])->assertCreated();
});

test('access codes can be re-enabled and unused ones deleted; redeemed ones only disabled', function (): void {
    $w = lmsWorld();
    $codes = asToken($w['teacherToken'])->postJson('/api/v1/access-codes/generate', ['target_type' => 'wallet', 'count' => 2, 'amount_cents' => 1000])
        ->assertCreated()->json('data.codes');
    [$a, $b] = [$codes[0]['id'], $codes[1]['id']];

    asToken($w['teacherToken'])->postJson("/api/v1/access-codes/{$a}/disable")->assertOk()->assertJsonPath('data.code.status', 'disabled');
    asToken($w['teacherToken'])->postJson("/api/v1/access-codes/{$a}/enable")->assertOk()->assertJsonPath('data.code.status', 'active');
    asToken(lmsStudentToken($w['s1']))->postJson('/api/v1/access-codes/redeem', ['code' => $codes[0]['code']])->assertOk();

    asToken($w['teacherToken'])->deleteJson("/api/v1/access-codes/{$a}")->assertStatus(409);
    asToken($w['centerToken'])->deleteJson("/api/v1/access-codes/{$b}")->assertForbidden();
    asToken($w['teacherToken'])->deleteJson("/api/v1/access-codes/{$b}")->assertOk();
    asToken($w['teacherToken'])->getJson('/api/v1/access-codes')->assertOk()->assertJsonPath('meta.total', 1);
});

test('voiding a payment keeps the record, cancels the enrollment and refunds a wallet payment', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/wallet/adjust', ['student_id' => $w['s1']['id'], 'type' => 'credit', 'amount_cents' => 20000])->assertCreated();
    $student = lmsStudentToken($w['s1']);
    $purchase = asToken($student)->postJson('/api/v1/courses/'.$c['course'].'/purchase')->assertCreated();
    $payment = $purchase->json('data.payment.id');
    $enrollment = $purchase->json('data.enrollment.id');
    $paid = $purchase->json('data.payment.amount_cents');

    asToken($student)->postJson("/api/v1/payments/{$payment}/void")->assertForbidden();
    asToken($w['teacherToken'])->postJson("/api/v1/payments/{$payment}/void", ['reason' => 'دفع بالخطأ'])->assertOk()
        ->assertJsonPath('data.payment.status', 'voided')
        ->assertJsonPath('data.payment.void_reason', 'دفع بالخطأ')
        ->assertJsonPath('data.refunded_to_wallet_cents', $paid);
    asToken($w['teacherToken'])->postJson("/api/v1/payments/{$payment}/void")->assertStatus(409);

    asToken($student)->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('data.balance_cents', 20000);
    asToken($w['teacherToken'])->getJson("/api/v1/payments/{$payment}")->assertOk()->assertJsonPath('data.invoice.status', 'voided');
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'])->assertForbidden()->assertJsonPath('error.code', 'NOT_ENROLLED');
    asToken($w['teacherToken'])->postJson("/api/v1/enrollments/{$enrollment}/activate")->assertStatus(409);
});

test('a cancelled enrollment can be turned back on and push tokens removed', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $enrollment = asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->json('data.enrollments.0.id');
    asToken($w['teacherToken'])->postJson("/api/v1/enrollments/{$enrollment}/cancel")->assertOk()->assertJsonPath('data.enrollment.status', 'cancelled');
    asToken($w['teacherToken'])->postJson("/api/v1/enrollments/{$enrollment}/activate")->assertOk()->assertJsonPath('data.enrollment.status', 'active');

    $student = lmsStudentToken($w['s1']);
    asToken($student)->postJson('/api/v1/notifications/push-tokens', ['token' => 'fcm-123', 'platform' => 'android'])->assertCreated();
    asToken($student)->deleteJson('/api/v1/notifications/push-tokens', ['token' => 'fcm-123'])->assertOk()->assertJsonPath('data.deleted', true);
    asToken($student)->deleteJson('/api/v1/notifications/push-tokens', ['token' => 'fcm-123'])->assertOk()->assertJsonPath('data.deleted', false);
});

test('admin can delete a plan', function (): void {
    $w = lmsWorld();
    $plan = asToken($w['sup'])->postJson('/api/v1/plans', [
        'name_ar' => 'باقة مؤقتة', 'name_en' => 'Temp plan', 'features' => ['has_exams' => false],
        'prices' => [['key' => '1m', 'label_ar' => 'شهر', 'label_en' => '1 month', 'months' => 1, 'price_cents' => 1000]],
    ])->assertCreated()->json('data.plan.id');

    asToken($w['teacherToken'])->deleteJson("/api/v1/plans/{$plan}")->assertForbidden();
    asToken($w['sup'])->deleteJson("/api/v1/plans/{$plan}")->assertOk()->assertJsonPath('data.deleted', true);
    $this->getJson("/api/v1/plans/{$plan}")->assertNotFound();
});
