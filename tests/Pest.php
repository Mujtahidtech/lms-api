<?php

use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Actions\RegisterSupervisorAction;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\Unit;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Domain\Tenancy\Actions\RegisterIndependentTeacherAction;
use App\Domain\Tenancy\Actions\ReviewPendingAccountAction;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function asToken(string $token): TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/**
 * Builds a full LMS world through the public API:
 * supervisor, an all-features plan, an independent teacher, a center + center teacher, and 2 sibling students.
 *
 * @param  array<string, mixed>  $features
 * @return array<string, mixed>
 */
function lmsWorld(array $features = []): array
{
    $t = test();
    $sup = $t->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])->postJson('/api/v1/auth/mujtahid-admin/register', [
        'name' => 'Supervisor', 'email' => 'sup@lms.test', 'password' => 'Password123!',
    ])->assertCreated()->json('data.token');

    $planId = asToken($sup)->postJson('/api/v1/plans', [
        'name_ar' => 'الباقة الكاملة', 'name_en' => 'Full',
        'prices' => [['key' => '1m', 'label_ar' => 'شهر', 'label_en' => '1 month', 'months' => 1, 'price_cents' => 50000]],
        'features' => array_merge([
            'has_chapters' => true, 'has_exams' => true, 'has_assistants' => true, 'has_live' => true,
            'has_assignments' => true, 'max_students' => 100, 'max_courses' => -1,
        ], $features),
    ])->assertCreated()->json('data.plan.id');

    $indep = test()->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Indep Teacher', 'email' => 'indep@lms.test', 'mobile' => '01000000001', 'password' => 'Password123!', 'subject_en' => 'Math',
    ])->assertCreated();
    asToken($sup)->postJson('/api/v1/admin/accounts/'.$indep->json('data.teacher.user_id').'/approve', ['plan_id' => $planId, 'price_key' => '1m'])->assertOk();
    $teacherToken = lmsLogin('indep@lms.test');

    $center = test()->postJson('/api/v1/auth/center/register', [
        'name' => 'Center A', 'email' => 'center@lms.test', 'mobile' => '01000000002', 'password' => 'Password123!',
    ])->assertCreated();
    asToken($sup)->postJson('/api/v1/admin/accounts/'.$center->json('data.center.user_id').'/approve', ['plan_id' => $planId, 'trial_days' => 14])->assertOk();
    $centerToken = lmsLogin('center@lms.test');
    $centerId = $center->json('data.center.id');

    $ct = asToken($centerToken)->postJson("/api/v1/centers/{$centerId}/teachers", [
        'name' => 'Center Teacher', 'email' => 'ct@lms.test', 'mobile' => '01000000003', 'password' => 'Password123!', 'subject_ar' => 'فيزياء',
    ])->assertCreated();

    $s1 = asToken($teacherToken)->postJson('/api/v1/students', ['name' => 'Student One', 'parent_mobile' => '01100000001', 'sibling_group_code' => 'FAM1'])->assertCreated();
    $s2 = asToken($teacherToken)->postJson('/api/v1/students', ['name' => 'Student Two', 'parent_mobile' => '01100000001', 'sibling_group_code' => 'FAM1'])->assertCreated();

    return [
        'sup' => $sup,
        'planId' => $planId,
        'teacherToken' => $teacherToken,
        'teacherId' => $indep->json('data.teacher.id'),
        'teacherUserId' => $indep->json('data.teacher.user_id'),
        'centerToken' => $centerToken,
        'centerId' => $centerId,
        'centerTeacherId' => $ct->json('data.teacher.id'),
        'centerTeacherToken' => lmsLogin('ct@lms.test'),
        's1' => ['id' => $s1->json('data.student.id'), 'user_id' => $s1->json('data.student.user_id'), 'slug' => $s1->json('data.credentials.slug'), 'password' => $s1->json('data.credentials.password')],
        's2' => ['id' => $s2->json('data.student.id'), 'user_id' => $s2->json('data.student.user_id'), 'slug' => $s2->json('data.credentials.slug'), 'password' => $s2->json('data.credentials.password')],
    ];
}

function lmsLogin(string $login, string $password = 'Password123!', ?string $device = null): string
{
    app('auth')->forgetGuards();

    return test()->withToken('')->postJson('/api/v1/auth/login', array_filter([(str_contains($login, '@') ? 'email' : 'login') => $login, 'password' => $password, 'device_id' => $device]))
        ->assertOk()->json('data.token');
}

/** @param  array<string, mixed>  $student */
function lmsStudentToken(array $student, string $device = 'device-1'): string
{
    return lmsLogin($student['slug'], $student['password'], $device);
}

/** Course with one unit and two lessons (second one sequentially locked), published. */
function lmsCourse(string $token, array $overrides = []): array
{
    $course = asToken($token)->postJson('/api/v1/courses', array_merge([
        'title_ar' => 'كورس الرياضيات', 'title_en' => 'Math course', 'pricing_type' => 'full_course', 'price_cents' => 10000,
        'allow_sibling_discount' => true, 'sibling_discount_percent' => 20, 'sequential_lock' => true,
    ], $overrides))->assertCreated()->json('data.course.id');

    $unit = asToken($token)->postJson("/api/v1/courses/{$course}/units", ['title_ar' => 'الوحدة الأولى'])->assertCreated()->json('data.unit.id');
    $l1 = asToken($token)->postJson('/api/v1/lessons', ['unit_id' => $unit, 'title_ar' => 'الدرس 1', 'type' => 'video'])->assertCreated()->json('data.lesson.id');
    $l2 = asToken($token)->postJson('/api/v1/lessons', ['unit_id' => $unit, 'title_ar' => 'الدرس 2', 'type' => 'pdf'])->assertCreated()->json('data.lesson.id');
    asToken($token)->postJson("/api/v1/courses/{$course}/publish")->assertOk();

    return ['course' => $course, 'unit' => $unit, 'l1' => $l1, 'l2' => $l2];
}

/*
|--------------------------------------------------------------------------
| Unit test fixtures (built with the domain actions, no HTTP)
|--------------------------------------------------------------------------
*/

/** @param  array<string, mixed>  $features */
function unitPlan(array $features = []): Plan
{
    return Plan::query()->create([
        'name_ar' => 'باقة', 'name_en' => 'Plan '.Str::random(5), 'is_active' => true,
        'prices' => [['key' => '1m', 'label_ar' => 'شهر', 'label_en' => '1 month', 'months' => 1, 'price_cents' => 50000]],
        'features' => array_merge([
            'has_chapters' => true, 'has_exams' => true, 'has_assistants' => true, 'has_live' => true,
            'has_assignments' => true, 'max_students' => 100, 'max_courses' => -1,
        ], $features),
    ]);
}

function unitSupervisor(): User
{
    return app(RegisterSupervisorAction::class)
        ->execute(['name' => 'Sup', 'email' => 'sup'.Str::random(6).'@lms.test', 'password' => 'Password123!'])['user'];
}

/** Approved independent teacher; with a plan unless $plan is false. */
function unitTeacher(Plan|false|null $plan = null, ?string $mobile = null): Teacher
{
    $teacher = app(RegisterIndependentTeacherAction::class)->execute([
        'name' => 'Teacher', 'email' => 't'.Str::lower(Str::random(8)).'@lms.test', 'mobile' => $mobile ?? '010'.random_int(10000000, 99999999), 'password' => 'Password123!', 'subject_en' => 'Math',
    ]);
    $supervisor = unitSupervisor();
    app(ReviewPendingAccountAction::class)->approve($supervisor, $teacher->user);
    if ($plan !== false) {
        app(SubscriptionService::class)->grant($teacher->refresh(), $plan ?? unitPlan(), '1m', null, $supervisor);
    }

    return $teacher->refresh()->load('user');
}

function unitStudent(Teacher $teacher, ?string $sibling = null): Student
{
    return app(CreateStudentAction::class)->execute($teacher->user->refresh(), array_filter([
        'name' => 'Student '.Str::random(6), 'parent_mobile' => '01100000001', 'sibling_group_code' => $sibling,
    ]))['student']->load('user');
}

/**
 * Published course with one unit and two lessons.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{course: Course, unit: Unit, l1: Lesson, l2: Lesson}
 */
function unitCourse(Teacher $teacher, array $attributes = []): array
{
    $course = Course::query()->create(array_merge([
        'teacher_id' => $teacher->id, 'center_id' => $teacher->center_id, 'title_ar' => 'كورس', 'title_en' => 'Course',
        'pricing_type' => 'full_course', 'price_cents' => 10000, 'status' => 'published', 'published_at' => now(),
        'allow_sibling_discount' => true, 'sibling_discount_percent' => 20, 'sequential_lock' => true,
    ], $attributes));
    $unit = $course->units()->create(['title_ar' => 'وحدة', 'sort' => 1]);
    $l1 = $unit->lessons()->create(['course_id' => $course->id, 'title_ar' => 'درس 1', 'type' => 'video', 'sort' => 1]);
    $l2 = $unit->lessons()->create(['course_id' => $course->id, 'title_ar' => 'درس 2', 'type' => 'pdf', 'sort' => 2]);

    return ['course' => $course->refresh(), 'unit' => $unit, 'l1' => $l1->refresh(), 'l2' => $l2->refresh()];
}
