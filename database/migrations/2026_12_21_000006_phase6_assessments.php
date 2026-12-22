<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_banks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->string('subject', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->string('type', 20);
            $table->text('body_ar');
            $table->text('body_en')->nullable();
            $table->string('image_path')->nullable();
            $table->decimal('points', 6, 2)->default(1);
            $table->boolean('correct_boolean')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->text('explanation_en')->nullable();
            $table->boolean('allow_image_answer')->default(false);
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('question_id')->constrained('questions')->cascadeOnDelete();
            $table->text('body_ar');
            $table->text('body_en')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->integer('sort')->default(0);
        });

        Schema::create('exams', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->foreignUlid('course_id')->nullable()->constrained('courses')->cascadeOnDelete();
            $table->foreignUlid('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignUlid('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignUlid('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->foreignUlid('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->boolean('is_surprise')->default(false);
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('max_attempts')->default(1);
            $table->unsignedTinyInteger('pass_percent')->nullable();
            $table->boolean('show_result_immediately')->default(true);
            $table->boolean('shuffle_questions')->default(false);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignUlid('question_id')->constrained('questions')->cascadeOnDelete();
            $table->decimal('points', 6, 2)->default(1);
            $table->integer('sort')->default(0);
            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('exam_attempts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->default(0);
            $table->string('status', 20)->default('in_progress')->index();
            $table->foreignUlid('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('grader_note')->nullable();
            $table->timestamps();
        });

        Schema::create('attempt_answers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignUlid('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignUlid('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->boolean('boolean_answer')->nullable();
            $table->text('essay_text')->nullable();
            $table->string('answer_image_path')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('points_awarded', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'question_id']);
        });

        Schema::create('assignments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->foreignUlid('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignUlid('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->foreignUlid('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('attachment_path')->nullable();
            $table->unsignedSmallInteger('max_score');
            $table->timestamp('due_at')->nullable();
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignUlid('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamp('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['assignment_submissions', 'assignments', 'attempt_answers', 'exam_attempts', 'exam_questions', 'exams', 'question_options', 'questions', 'question_banks'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
