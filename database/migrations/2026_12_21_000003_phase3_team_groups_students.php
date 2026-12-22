<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistants', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['center_id', 'teacher_id']);
        });

        Schema::create('groups', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('center_id')->nullable()->constrained('centers')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->nullable()->constrained('teachers')->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('grade_level', 100)->nullable();
            $table->string('schedule_ar')->nullable();
            $table->string('schedule_en')->nullable();
            $table->unsignedInteger('max_students')->nullable();
            $table->timestamps();
            $table->index(['center_id', 'teacher_id']);
        });

        Schema::create('group_members', function (Blueprint $table): void {
            $table->foreignUlid('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['group_id', 'student_id']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('sibling_group_code', 50)->nullable()->index();
            $table->integer('wallet_balance_cents')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex(['sibling_group_code']);
            $table->dropColumn(['sibling_group_code', 'wallet_balance_cents']);
        });
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('assistants');
    }
};
