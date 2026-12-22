<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->json('prices');
            $table->json('features');
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulidMorphs('subscriber');
            $table->foreignUlid('plan_id')->constrained('plans');
            $table->string('price_key')->nullable();
            $table->json('custom_features')->nullable();
            $table->string('status', 20)->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->unsignedInteger('amount_paid_cents')->default(0);
            $table->string('payment_method', 20)->default('manual');
            $table->string('gateway')->nullable();
            $table->string('gateway_ref')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUlid('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expiring_notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
