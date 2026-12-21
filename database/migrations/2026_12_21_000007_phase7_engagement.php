<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->foreignUlid('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignUlid('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->foreignUlid('live_session_id')->nullable();
            $table->date('date');
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->foreignUlid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['student_id', 'date']);
            $table->unique(['student_id', 'date', 'group_id', 'course_id', 'lesson_id'], 'attendance_unique_session');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->string('notifiable_id', 26);
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id']);
        });

        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('channel', 20);
            $table->string('type', 40);
            $table->boolean('enabled')->default(true);
            $table->unsignedTinyInteger('low_score_threshold')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'channel', 'type']);
        });

        Schema::create('device_push_tokens', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 512)->unique();
            $table->string('platform', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['device_push_tokens', 'notification_preferences', 'notifications', 'attendance_records'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
