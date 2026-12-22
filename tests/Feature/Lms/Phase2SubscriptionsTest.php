<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

test('plans are public, supervisor-managed, and validated', function (): void {
    $w = lmsWorld();

    $this->getJson('/api/v1/plans')->assertOk()->assertJsonCount(1, 'data.plans');
    asToken($w['teacherToken'])->postJson('/api/v1/plans', ['name_ar' => 'x'])->assertForbidden();
    asToken($w['sup'])->postJson('/api/v1/plans', ['name_ar' => 'x', 'name_en' => 'x', 'prices' => [], 'features' => []])->assertUnprocessable();

    asToken($w['sup'])->putJson("/api/v1/plans/{$w['planId']}", ['name_en' => 'Full Plus'])->assertOk()->assertJsonPath('data.plan.name_en', 'Full Plus');
});

test('cash checkout stays pending until the supervisor activates it', function (): void {
    $w = lmsWorld();

    $sub = asToken($w['teacherToken'])->postJson('/api/v1/subscriptions/checkout', ['plan_id' => $w['planId'], 'price_key' => '1m'])
        ->assertCreated()->assertJsonPath('data.subscription.status', 'pending');

    asToken($w['teacherToken'])->postJson('/api/v1/subscriptions/checkout', ['plan_id' => $w['planId'], 'price_key' => 'nope'])->assertUnprocessable();
    asToken($w['centerTeacherToken'])->getJson('/api/v1/subscriptions/current')->assertForbidden();

    $activated = asToken($w['sup'])->postJson('/api/v1/admin/subscriptions/'.$sub->json('data.subscription.id').'/activate')
        ->assertOk()->assertJsonPath('data.subscription.status', 'active');

    // Renewal is queued after the running month.
    expect(substr($activated->json('data.subscription.starts_at'), 0, 7))->toBe(now()->addMonthNoOverflow()->format('Y-m'));

    asToken($w['teacherToken'])->getJson('/api/v1/subscriptions/current')->assertOk()->assertJsonPath('data.subscription.status', 'active');
    asToken($w['sup'])->getJson('/api/v1/admin/subscriptions?status=active')->assertOk();
});

test('feature gates use plan features plus custom features', function (): void {
    $w = lmsWorld(['has_chapters' => false]);
    $c = lmsCourse($w['teacherToken']);

    asToken($w['teacherToken'])->postJson("/api/v1/units/{$c['unit']}/chapters", ['title_ar' => 'فصل'])
        ->assertStatus(402)->assertJsonPath('error.code', 'FEATURE_NOT_IN_PLAN');

    $subId = asToken($w['teacherToken'])->getJson('/api/v1/subscriptions/current')->json('data.subscription.id');
    asToken($w['sup'])->putJson("/api/v1/admin/subscriptions/{$subId}/custom-features", ['custom_features' => ['has_chapters' => true]])
        ->assertOk()->assertJsonPath('data.effective_features.has_chapters', true);

    asToken($w['teacherToken'])->postJson("/api/v1/units/{$c['unit']}/chapters", ['title_ar' => 'فصل'])->assertCreated();
});

test('max_students limit is enforced', function (): void {
    $w = lmsWorld(['max_students' => 2]);

    asToken($w['teacherToken'])->postJson('/api/v1/students', ['name' => 'Third', 'parent_mobile' => '01100000009'])->assertStatus(402);
});

test('expired subscriptions move to past_due then suspended', function (): void {
    $w = lmsWorld();

    $this->travel(32)->days();
    Artisan::call('subscriptions:sync');
    asToken($w['teacherToken'])->getJson('/api/v1/subscriptions/current')->assertJsonPath('data.subscription.status', 'past_due');

    $this->travel(8)->days();
    Artisan::call('subscriptions:sync');
    asToken($w['teacherToken'])->getJson('/api/v1/subscriptions/current')->assertJsonPath('data.subscription', null);

    asToken($w['teacherToken'])->postJson('/api/v1/courses', ['title_ar' => 'x', 'pricing_type' => 'free'])->assertStatus(402);
    asToken($w['teacherToken'])->postJson('/api/v1/exams', ['title_ar' => 'x', 'duration_minutes' => 10])->assertStatus(402);
});
