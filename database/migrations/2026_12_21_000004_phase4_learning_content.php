<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('grade_level', 100)->nullable();
            $table->string('cover_path')->nullable();
            $table->string('pricing_type', 20)->default('free');
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedSmallInteger('access_days')->nullable();
            $table->boolean('allow_sibling_discount')->default(false);
            $table->unsignedTinyInteger('sibling_discount_percent')->default(0);
            $table->boolean('sequential_lock')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['center_id', 'teacher_id']);
        });

        Schema::create('units', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('chapters', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignUlid('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignUlid('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignUlid('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->string('type', 20)->default('video');
            $table->longText('content_ar')->nullable();
            $table->longText('content_en')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->boolean('is_free_preview')->default(false);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('lesson_assets', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('video_provider', 20)->nullable();
            $table->string('video_id')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
        });

        Schema::create('lesson_notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->foreignUlid('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->longText('body_ar');
            $table->longText('body_en')->nullable();
            $table->timestamps();
        });

        Schema::create('lesson_comments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('parent_id')->nullable()->constrained('lesson_comments')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::create('lesson_progress', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('watched_percentage')->default(0);
            $table->unsignedInteger('last_position_seconds')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['lesson_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['lesson_progress', 'lesson_comments', 'lesson_notes', 'lesson_assets', 'lessons', 'chapters', 'units', 'courses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
