<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('exam: build, attempt, auto-grade, manual essay grade, results and parent alerts', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $guardian = asToken($w['teacherToken'])->postJson('/api/v1/guardians', ['student_id' => $w['s1']['id'], 'name' => 'Parent One'])->assertCreated();
    $guardianToken = lmsLogin($guardian->json('data.credentials.slug'), $guardian->json('data.credentials.password'));

    $bank = asToken($w['teacherToken'])->postJson('/api/v1/question-banks', ['title_ar' => 'بنك 1'])->assertCreated()->json('data.bank.id');
    $mcq = asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/questions", [
        'type' => 'mcq', 'body_ar' => '2+2؟', 'points' => 2, 'options' => ['3', '4', '5'], 'correct_index' => 1,
    ])->assertCreated()->json('data.question');
    $tf = asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/questions", [
        'type' => 'true_false', 'body_ar' => 'الأرض كروية', 'points' => 2, 'correct_boolean' => true,
    ])->assertCreated()->json('data.question');
    $essay = asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/questions", [
        'type' => 'essay', 'body_ar' => 'اشرح', 'points' => 6, 'allow_image_answer' => true,
    ])->assertCreated()->json('data.question');

    $exam = asToken($w['teacherToken'])->postJson('/api/v1/exams', [
        'title_ar' => 'امتحان الوحدة', 'duration_minutes' => 30, 'unit_id' => $c['unit'], 'status' => 'published', 'pass_percent' => 50,
    ])->assertCreated()->assertJsonPath('data.exam.course_id', $c['course'])->json('data.exam.id');

    asToken($w['teacherToken'])->postJson("/api/v1/exams/{$exam}/questions", ['questions' => [
        ['question_id' => $mcq['id']], ['question_id' => $tf['id']], ['question_id' => $essay['id']],
    ]])->assertOk();

    $student = lmsStudentToken($w['s1']);
    asToken(lmsStudentToken($w['s2']))->postJson("/api/v1/exams/{$exam}/attempts")->assertForbidden();
    asToken($student)->getJson('/api/v1/my/exams')->assertOk()->assertJsonPath('data.exams.0.attempts_left', 1);

    $start = asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertCreated();
    $paper = collect($start->json('data.questions'));
    expect($paper)->toHaveCount(3)->and(json_encode($paper))->not->toContain('is_correct');

    $wrongOption = collect($paper->firstWhere('id', $mcq['id'])['options'])->firstWhere('body_ar', '3')['id'];
    $attemptId = $start->json('data.attempt.id');

    asToken($student)->postJson("/api/v1/attempts/{$attemptId}/submit", ['answers' => [
        ['question_id' => $mcq['id'], 'option_id' => $wrongOption],
        ['question_id' => $tf['id'], 'boolean_answer' => true],
        ['question_id' => $essay['id'], 'essay_text' => 'إجابة مقالية'],
    ]])->assertOk()->assertJsonPath('data.attempt.status', 'submitted')->assertJsonPath('data.result_visible', false);

    asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertUnprocessable();

    $review = asToken($w['teacherToken'])->getJson("/api/v1/attempts/{$attemptId}")->assertOk();
    $essayAnswer = collect($review->json('data.attempt.answers'))->firstWhere('question_id', $essay['id'])['id'];

    asToken($w['teacherToken'])->postJson("/api/v1/attempts/{$attemptId}/grade", ['grades' => [['answer_id' => $essayAnswer, 'points_awarded' => 1]]])
        ->assertOk()->assertJsonPath('data.attempt.status', 'graded')->assertJsonPath('data.attempt.score', 3)->assertJsonPath('data.attempt.passed', false);

    asToken($student)->getJson("/api/v1/attempts/{$attemptId}")->assertOk()->assertJsonPath('data.result_visible', true);
    asToken($w['teacherToken'])->getJson("/api/v1/exams/{$exam}/results")->assertOk()->assertJsonPath('data.stats.attempts', 1);
    asToken($w['teacherToken'])->get("/api/v1/exams/{$exam}/results/export")->assertOk()->assertDownload();

    $types = collect(asToken($guardianToken)->getJson('/api/v1/notifications')->assertOk()->json('data.notifications'))->pluck('type');
    expect($types)->toContain('exam_result', 'low_score');
});

test('exam timing rules: closed exams and expired attempts', function (): void {
    $w = lmsWorld();
    $exam = asToken($w['teacherToken'])->postJson('/api/v1/exams', [
        'title_ar' => 'مفاجئ', 'duration_minutes' => 5, 'is_surprise' => true, 'status' => 'published',
        'opens_at' => now()->addHour()->toISOString(), 'closes_at' => now()->addHours(2)->toISOString(),
    ])->assertCreated()->json('data.exam.id');
    $student = lmsStudentToken($w['s1']);

    asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertUnprocessable();

    $this->travel(61)->minutes();
    $attempt = asToken($student)->postJson("/api/v1/exams/{$exam}/attempts")->assertCreated()->json('data.attempt.id');

    $this->travel(10)->minutes();
    asToken($student)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => []])->assertOk()->assertJsonPath('data.attempt.status', 'graded');
});

test('assignments: submit file, grade, late flag', function (): void {
    Storage::fake('local');
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();

    $assignment = asToken($w['teacherToken'])->postJson('/api/v1/assignments', [
        'course_id' => $c['course'], 'lesson_id' => $c['l1'], 'title_ar' => 'واجب 1', 'max_score' => 10, 'due_at' => now()->addDay()->toISOString(),
    ])->assertCreated()->json('data.assignment.id');

    $student = lmsStudentToken($w['s1']);
    asToken($student)->getJson('/api/v1/assignments')->assertOk()->assertJsonPath('meta.total', 1);
    $submission = asToken($student)->post("/api/v1/assignments/{$assignment}/submit", [
        'file' => UploadedFile::fake()->create('hw.pdf', 100, 'application/pdf'), 'notes' => 'تم',
    ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.submission.is_late', false)->json('data.submission.id');

    asToken(lmsStudentToken($w['s2']))->post("/api/v1/assignments/{$assignment}/submit", ['notes' => 'x'], ['Accept' => 'application/json'])->assertForbidden();

    $url = asToken($w['teacherToken'])->getJson("/api/v1/assignments/{$assignment}/submissions")->assertOk()->json('data.submissions.0.file_url');
    $this->get($url)->assertOk();

    asToken($w['teacherToken'])->postJson("/api/v1/assignments/submissions/{$submission}/grade", ['score' => 11])->assertUnprocessable();
    asToken($w['teacherToken'])->postJson("/api/v1/assignments/submissions/{$submission}/grade", ['score' => 9, 'feedback' => 'ممتاز'])->assertOk();

    $types = collect(asToken($student)->getJson('/api/v1/notifications')->json('data.notifications'))->pluck('type');
    expect($types)->toContain('assignment_graded');
});
