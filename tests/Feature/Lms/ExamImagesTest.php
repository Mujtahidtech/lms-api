<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A real image file (fake()->image() needs the GD extension). */
function samplePng(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents(base_path('postman/files/question-diagram.png')));
}

/** @return array{question: string, exam: string} */
function examWithImageQuestion(string $token, int $minutes = 30): array
{
    $bank = asToken($token)->postJson('/api/v1/question-banks', ['title_ar' => 'بنك'])->assertCreated()->json('data.bank.id');
    $question = asToken($token)->post("/api/v1/question-banks/{$bank}/questions", [
        'type' => 'essay', 'body_ar' => 'اشرح الرسم', 'points' => 5, 'allow_image_answer' => 1,
        'image' => samplePng('diagram.png'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.question.id');
    $exam = asToken($token)->postJson('/api/v1/exams', ['title_ar' => 'امتحان', 'duration_minutes' => $minutes, 'status' => 'published'])->assertCreated()->json('data.exam.id');
    asToken($token)->postJson("/api/v1/exams/{$exam}/questions", ['questions' => [['question_id' => $question]]])->assertOk();

    return ['question' => $question, 'exam' => $exam];
}

test('question images and answer photos come back as links that open', function (): void {
    Storage::fake('local');
    $w = lmsWorld();
    $e = examWithImageQuestion($w['teacherToken']);
    $student = lmsStudentToken($w['s1']);

    $url = asToken($w['teacherToken'])->getJson('/api/v1/questions/'.$e['question'])->assertOk()->json('data.question.image_url');
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(preg_replace('/signature=[^&]+/', 'signature=bad', $url))->assertForbidden();

    // The student sees the image on the exam paper, still without the answers.
    $start = asToken($student)->postJson('/api/v1/exams/'.$e['exam'].'/attempts')->assertCreated()->assertJsonMissingPath('data.questions.0.explanation_ar');
    $this->get($start->json('data.questions.0.image_url'))->assertOk();

    $attempt = $start->json('data.attempt.id');
    asToken($student)->post("/api/v1/attempts/{$attempt}/submit", [
        'answers' => [['question_id' => $e['question'], 'essay_image' => samplePng('answer.png')]],
    ], ['Accept' => 'application/json'])->assertOk();

    // The teacher opens the student's photo while grading.
    $review = asToken($w['teacherToken'])->getJson("/api/v1/attempts/{$attempt}")->assertOk();
    $this->get($review->json('data.attempt.answers.0.answer_image_url'))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get($review->json('data.attempt.answers.0.question.image_url'))->assertOk();
});

test('a question without an image has a null link', function (): void {
    $w = lmsWorld();
    $bank = asToken($w['teacherToken'])->postJson('/api/v1/question-banks', ['title_ar' => 'بنك'])->json('data.bank.id');
    asToken($w['teacherToken'])->postJson("/api/v1/question-banks/{$bank}/questions", ['type' => 'true_false', 'body_ar' => 'س', 'points' => 1, 'correct_boolean' => true])
        ->assertCreated()->assertJsonPath('data.question.image_url', null);
});

test('on R2 the image link is the R2 link and lasts for the whole of a long exam', function (): void {
    config(['lms.uploads.disk' => 'r2']);
    Storage::fake('r2');
    Storage::disk('r2')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expires): string => "https://bucket.r2.test/{$path}?expires=".$expires->getTimestamp(),
    );
    $w = lmsWorld();
    $e = examWithImageQuestion($w['teacherToken'], 300);

    $url = asToken(lmsStudentToken($w['s1']))->postJson('/api/v1/exams/'.$e['exam'].'/attempts')->assertCreated()->json('data.questions.0.image_url');
    expect($url)->toStartWith('https://bucket.r2.test/questions/')
        ->and((int) explode('expires=', $url)[1])->toBeGreaterThanOrEqual(now()->addMinutes(300)->getTimestamp());
});
