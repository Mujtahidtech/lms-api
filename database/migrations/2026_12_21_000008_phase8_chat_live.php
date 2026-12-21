<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('type', 10);
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->foreignUlid('group_id')->nullable()->unique()->constrained('groups')->cascadeOnDelete();
            $table->foreignUlid('student_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['type', 'teacher_id', 'student_id']);
        });

        Schema::create('conversation_participants', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20);
            $table->timestamp('last_read_at')->nullable();
            $table->string('last_read_message_id', 26)->nullable();
            $table->boolean('is_muted')->default(false);
            $table->timestamp('muted_until')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('text');
            $table->text('body')->nullable();
            $table->foreignUlid('reply_to_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->foreignUlid('live_session_id')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('message_attachments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->timestamps();
        });

        Schema::create('live_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->foreignUlid('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->foreignUlid('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->foreignUlid('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignUlid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('title');
            $table->string('provider', 20);
            $table->string('room_id');
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('recording_url', 2048)->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('live_session_attendees', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('live_session_id')->constrained('live_sessions')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->unsignedSmallInteger('join_count')->default(1);
            $table->unique(['live_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['live_session_attendees', 'live_sessions', 'message_attachments', 'messages', 'conversation_participants', 'conversations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
