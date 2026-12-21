<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 5)->default('ar')->after('governorate');
        });

        Schema::table('centers', function (Blueprint $table): void {
            $table->string('name_en')->nullable()->after('name');
            $table->string('address_en')->nullable()->after('address');
            $table->json('grade_levels')->nullable();
            $table->unsignedTinyInteger('student_device_limit')->default(1);
            $table->timestamp('onboarding_completed_at')->nullable();
        });

        Schema::table('teachers', function (Blueprint $table): void {
            $table->string('subject_en', 120)->nullable()->after('subject');
            $table->unsignedTinyInteger('student_device_limit')->default(1);
            $table->timestamp('onboarding_completed_at')->nullable();
        });

        Schema::create('user_devices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('device_id', 191);
            $table->string('device_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');

        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropColumn(['subject_en', 'student_device_limit', 'onboarding_completed_at']);
        });

        Schema::table('centers', function (Blueprint $table): void {
            $table->dropColumn(['name_en', 'address_en', 'grade_levels', 'student_device_limit', 'onboarding_completed_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });
    }
};
