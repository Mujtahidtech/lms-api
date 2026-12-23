<?php

declare(strict_types=1);

use App\Domain\Assessments\Http\Controllers\AssignmentController;
use App\Domain\Assessments\Http\Controllers\ExamController;
use App\Domain\Assessments\Http\Controllers\QuestionBankController;
use Illuminate\Support\Facades\Route;

Route::middleware('signed')->group(function (): void {
    Route::get('media/assignments/{assignment}', [AssignmentController::class, 'downloadAttachment'])->name('media.assignment');
    Route::get('media/submissions/{submission}', [AssignmentController::class, 'downloadSubmission'])->name('media.submission');
    Route::get('media/questions/{question}', [QuestionBankController::class, 'image'])->name('media.question');
    Route::get('media/answers/{answer}', [ExamController::class, 'answerImage'])->name('media.answer');
});

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::middleware('feature:has_exams')->group(function (): void {
        Route::get('question-banks', [QuestionBankController::class, 'index']);
        Route::post('question-banks', [QuestionBankController::class, 'store']);
        Route::get('question-banks/{bank}', [QuestionBankController::class, 'show']);
        Route::put('question-banks/{bank}', [QuestionBankController::class, 'update']);
        Route::delete('question-banks/{bank}', [QuestionBankController::class, 'destroy']);
        Route::get('question-banks/{bank}/questions', [QuestionBankController::class, 'questions']);
        Route::post('question-banks/{bank}/questions', [QuestionBankController::class, 'storeQuestion']);
        Route::get('questions/{question}', [QuestionBankController::class, 'showQuestion']);
        Route::post('questions/{question}', [QuestionBankController::class, 'updateQuestion']);
        Route::put('questions/{question}', [QuestionBankController::class, 'updateQuestion']);
        Route::delete('questions/{question}', [QuestionBankController::class, 'destroyQuestion']);

        Route::post('exams', [ExamController::class, 'store']);
        Route::put('exams/{exam}', [ExamController::class, 'update']);
        Route::delete('exams/{exam}', [ExamController::class, 'destroy']);
        Route::post('exams/{exam}/questions', [ExamController::class, 'attachQuestions']);
        Route::delete('exams/{exam}/questions', [ExamController::class, 'detachQuestions']);
        Route::post('attempts/{attempt}/grade', [ExamController::class, 'grade']);
        Route::delete('attempts/{attempt}', [ExamController::class, 'destroyAttempt']);
    });

    Route::get('my/exams', [ExamController::class, 'myExams']);
    Route::get('exams', [ExamController::class, 'index']);
    Route::get('exams/{exam}', [ExamController::class, 'show']);
    Route::get('exams/{exam}/results', [ExamController::class, 'results']);
    Route::get('exams/{exam}/results/export', [ExamController::class, 'exportResults']);
    Route::post('exams/{exam}/attempts', [ExamController::class, 'start']);
    Route::get('attempts/{attempt}', [ExamController::class, 'showAttempt']);
    Route::post('attempts/{attempt}/submit', [ExamController::class, 'submit']);

    Route::get('assignments', [AssignmentController::class, 'index']);
    Route::get('assignments/{assignment}', [AssignmentController::class, 'show']);
    Route::post('assignments/{assignment}/submit', [AssignmentController::class, 'submit']);
    Route::middleware('feature:has_assignments')->group(function (): void {
        Route::post('assignments', [AssignmentController::class, 'store']);
        Route::put('assignments/{assignment}', [AssignmentController::class, 'update']);
        Route::delete('assignments/{assignment}', [AssignmentController::class, 'destroy']);
        Route::get('assignments/{assignment}/submissions', [AssignmentController::class, 'submissions']);
        Route::post('assignments/submissions/{submission}/grade', [AssignmentController::class, 'grade']);
        Route::delete('assignments/submissions/{submission}', [AssignmentController::class, 'destroySubmission']);
    });
});
