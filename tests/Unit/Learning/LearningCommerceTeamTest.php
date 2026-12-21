<?php

declare(strict_types=1);

use App\Domain\Chat\Models\Conversation;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Commerce\Models\WalletTransaction;
use App\Domain\Commerce\Services\EnrollmentService;
use App\Domain\Commerce\Services\WalletService;
use App\Domain\Learning\Models\Course;
use App\Domain\Learning\Models\LessonAsset;
use App\Domain\Learning\Models\LessonProgress;
use App\Domain\Learning\Services\CourseAccess;
use App\Domain\Learning\Services\MediaUrlService;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Team\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function enrollments(): EnrollmentService
{
    return app(EnrollmentService::class);
}

describe('Team · Group', function (): void {
    it('belongs to an owner, holds students and is bilingual', function (): void {
        $teacher = unitTeacher();
        $group = Group::query()->create(['teacher_id' => $teacher->id, 'name_ar' => 'السبت', 'name_en' => 'Saturday', 'max_students' => 30]);
        $group->students()->attach([unitStudent($teacher)->id, unitStudent($teacher)->id]);

        app()->setLocale('en');
        expect($group->students()->count())->toBe(2)
            ->and($group->toArray()['name'])->toBe('Saturday');
    });

    it('syncs the group chat when members change', function (): void {
        $teacher = unitTeacher();
        $group = Group::query()->create(['teacher_id' => $teacher->id, 'name_ar' => 'g']);
        $student = unitStudent($teacher);
        $group->students()->attach($student->id);

        event(new GroupMembersChanged($group));

        $conversation = Conversation::query()->where('group_id', $group->id)->firstOrFail();
        expect($conversation->participants()->pluck('user_id')->all())->toContain($teacher->user_id, $student->user_id);
    });
});

describe('Learning · CourseAccess', function (): void {
    it('orders lessons by unit, chapter-less lessons, chapters, then sort', function (): void {
        $c = unitCourse(unitTeacher());
        $chapter = $c['unit']->chapters()->create(['course_id' => $c['course']->id, 'title_ar' => 'فصل', 'sort' => 1]);
        $inChapter = $c['unit']->lessons()->create(['course_id' => $c['course']->id, 'chapter_id' => $chapter->id, 'title_ar' => 'x', 'type' => 'video', 'sort' => 0]);
        $unit2 = $c['course']->units()->create(['title_ar' => 'وحدة 2', 'sort' => 2]);
        $later = $unit2->lessons()->create(['course_id' => $c['course']->id, 'title_ar' => 'y', 'type' => 'video', 'sort' => 1]);

        expect(app(CourseAccess::class)->orderedLessonIds($c['course']))->toBe([$c['l1']->id, $c['l2']->id, $inChapter->id, $later->id]);
    });

    it('returns the right lock code for each case', function (): void {
        $teacher = unitTeacher();
        $c = unitCourse($teacher);
        $student = unitStudent($teacher);
        $access = app(CourseAccess::class);

        expect($access->lessonAccess($teacher->user, $c['l2']))->toBe(['allowed' => true])
            ->and($access->lessonAccess($student->user, $c['l1'])['code'])->toBe('NOT_ENROLLED')
            ->and($access->lessonAccess(unitStudent(unitTeacher())->user, $c['l1'])['code'])->toBe('FORBIDDEN');

        enrollments()->enroll($c['course'], $student, 'manual');
        expect($access->lessonAccess($student->user, $c['l1'])['allowed'])->toBeTrue()
            ->and($access->lessonAccess($student->user, $c['l2'])['code'])->toBe('LESSON_LOCKED');

        LessonProgress::query()->create(['lesson_id' => $c['l1']->id, 'student_id' => $student->id, 'watched_percentage' => 100, 'completed_at' => now()]);
        expect($access->lessonAccess($student->user, $c['l2'])['allowed'])->toBeTrue()
            ->and($access->progressPercent($student, $c['course']))->toBe(50);

        $c['l2']->update(['available_at' => now()->addDay()]);
        expect($access->lessonAccess($student->user, $c['l2']->refresh())['code'])->toBe('NOT_AVAILABLE_YET');
    });

    it('opens free previews and free courses without enrollment', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);
        $paid = unitCourse($teacher);
        $paid['l1']->update(['is_free_preview' => true]);
        $free = unitCourse($teacher, ['pricing_type' => 'free', 'price_cents' => 0, 'sequential_lock' => false]);
        $access = app(CourseAccess::class);

        expect($access->lessonAccess($student->user, $paid['l1']->refresh())['allowed'])->toBeTrue()
            ->and($access->lessonAccess($student->user, $free['l2'])['allowed'])->toBeTrue();
    });

    it('lists only published courses of the student owner in the catalog', function (): void {
        $teacher = unitTeacher();
        unitCourse($teacher);
        unitCourse($teacher, ['status' => 'draft']);
        unitCourse(unitTeacher());

        $query = app(CourseAccess::class)->scopeStudentCatalog(Course::query(), unitStudent($teacher));
        expect($query->count())->toBe(1);
    });
});

describe('Learning · MediaUrlService', function (): void {
    it('signs local files and adds a watermark', function (): void {
        $teacher = unitTeacher();
        $c = unitCourse($teacher);
        $student = unitStudent($teacher);
        $asset = LessonAsset::query()->create(['lesson_id' => $c['l1']->id, 'type' => 'video', 'file_path' => 'lessons/a.mp4']);

        $playback = app(MediaUrlService::class)->playback($asset, $student->user);

        expect($playback['provider'])->toBe('local')
            ->and($playback['watermark']['text'])->toContain($student->user->name)
            ->and(URL::hasValidSignature(Request::create($playback['url'])))->toBeTrue();
    });

    it('passes external videos through', function (): void {
        $c = unitCourse(unitTeacher());
        $asset = LessonAsset::query()->create(['lesson_id' => $c['l1']->id, 'type' => 'video', 'external_url' => 'https://v.example/1', 'video_provider' => 'youtube', 'video_id' => 'abc']);

        expect(app(MediaUrlService::class)->playback($asset, unitSupervisor()))
            ->toMatchArray(['provider' => 'youtube', 'url' => 'https://v.example/1', 'expires_at' => null]);
    });
});

describe('Commerce · EnrollmentService', function (): void {
    it('applies the sibling discount only when a sibling is enrolled', function (): void {
        $teacher = unitTeacher();
        $c = unitCourse($teacher);
        $a = unitStudent($teacher, 'FAM');
        $b = unitStudent($teacher, 'FAM');

        expect(enrollments()->quote($c['course'], $b))->toMatchArray(['total_cents' => 10000, 'sibling_discount_applied' => false]);

        enrollments()->enroll($c['course'], $a, 'manual');
        expect(enrollments()->quote($c['course'], $b))->toMatchArray(['discount_cents' => 2000, 'total_cents' => 8000, 'sibling_discount_applied' => true])
            ->and(enrollments()->quote($c['course'], $b, false)['total_cents'])->toBe(10000);
    });

    it('extends an active enrollment from its current end', function (): void {
        $teacher = unitTeacher();
        $c = unitCourse($teacher, ['pricing_type' => 'monthly', 'access_days' => null]);
        $student = unitStudent($teacher);

        $first = enrollments()->enroll($c['course'], $student, 'cash');
        $second = enrollments()->enroll($c['course'], $student, 'cash');

        expect($first->expires_at->toDateString())->toBe(now()->addDays(30)->toDateString())
            ->and($second->expires_at->toDateString())->toBe(now()->addDays(60)->toDateString())
            ->and(Enrollment::query()->count())->toBe(1);
    });

    it('gives lifetime access to a full course without access_days, and code durations win', function (): void {
        $teacher = unitTeacher();
        $c = unitCourse($teacher);
        $student = unitStudent($teacher);

        expect(enrollments()->enroll($c['course'], $student, 'manual')->expires_at)->toBeNull()
            ->and(enrollments()->enroll(unitCourse($teacher)['course'], $student, 'code', null, null, null, 10)->expires_at->toDateString())
            ->toBe(now()->addDays(10)->toDateString());
    });

    it('refuses students of another owner', function (): void {
        $c = unitCourse(unitTeacher());

        expect(fn () => enrollments()->enroll($c['course'], unitStudent(unitTeacher()), 'manual'))->toThrow(ValidationException::class);
    });

    it('marks an enrollment inactive once expired or cancelled', function (): void {
        $teacher = unitTeacher();
        $enrollment = enrollments()->enroll(unitCourse($teacher)['course'], unitStudent($teacher), 'manual', now()->addDay());

        expect($enrollment->isActive())->toBeTrue();
        $this->travel(2)->days();
        expect($enrollment->refresh()->isActive())->toBeFalse()
            ->and(enrollments()->cancel($enrollment)->status)->toBe('cancelled');
    });

    it('records payments with an invoice number', function (): void {
        $teacher = unitTeacher();
        $payment = enrollments()->recordPayment(unitCourse($teacher)['course'], unitStudent($teacher), 8000, 2000, 'cash');

        expect($payment->number)->toStartWith('INV-')->and($payment->status)->toBe('paid');
    });
});

describe('Commerce · WalletService', function (): void {
    it('credits and debits with a running balance and refuses overdrafts with 402', function (): void {
        $student = unitStudent(unitTeacher());
        $wallet = app(WalletService::class);

        $wallet->credit($student, 5000, 'code');
        $tx = $wallet->debit($student, 3000, 'purchase');

        expect($tx->balance_after_cents)->toBe(2000)
            ->and($student->refresh()->wallet_balance_cents)->toBe(2000)
            ->and(WalletTransaction::query()->count())->toBe(2)
            ->and(fn () => $wallet->debit($student, 2001, 'purchase'))->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(402));

        expect($student->refresh()->wallet_balance_cents)->toBe(2000);
    });
});
