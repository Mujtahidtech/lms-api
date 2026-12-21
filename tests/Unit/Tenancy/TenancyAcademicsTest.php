<?php

declare(strict_types=1);

use App\Domain\Academics\Actions\CreateGuardianAction;
use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Actions\CreateCenterTeacherAction;
use App\Domain\Tenancy\Actions\RegisterCenterAction;
use App\Domain\Tenancy\Actions\RegisterIndependentTeacherAction;
use App\Domain\Tenancy\Actions\ReviewPendingAccountAction;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('Registration', function (): void {
    it('creates a pending center owner with the center profile', function (): void {
        $center = app(RegisterCenterAction::class)->execute([
            'name' => 'Al Nour', 'mobile' => '01000000011', 'email' => 'Owner@Example.com', 'password' => 'Password123!',
        ]);

        expect($center->name)->toBe('Al Nour')
            ->and($center->user->role)->toBe(UserRole::Center)
            ->and($center->user->status)->toBe(AccountStatus::Pending)
            ->and($center->user->email)->toBe('owner@example.com');
    });

    it('creates a pending independent teacher', function (): void {
        $teacher = app(RegisterIndependentTeacherAction::class)->execute([
            'name' => 'T', 'mobile' => '01000000012', 'email' => 'u01000000012@lms.test', 'password' => 'Password123!', 'subject_ar' => 'فيزياء',
        ]);

        expect($teacher->center_id)->toBeNull()
            ->and($teacher->subject_ar)->toBe('فيزياء')
            ->and($teacher->user->status)->toBe(AccountStatus::Pending);
    });
});

describe('ReviewPendingAccountAction', function (): void {
    it('approves or rejects only pending accounts', function (): void {
        $review = app(ReviewPendingAccountAction::class);
        $supervisor = unitSupervisor();
        $a = app(RegisterIndependentTeacherAction::class)->execute(['name' => 'A', 'mobile' => '01000000013', 'email' => 'u01000000013@lms.test', 'password' => 'Password123!', 'subject_en' => 'x']);
        $b = app(RegisterIndependentTeacherAction::class)->execute(['name' => 'B', 'mobile' => '01000000014', 'email' => 'u01000000014@lms.test', 'password' => 'Password123!', 'subject_en' => 'x']);

        expect($review->approve($supervisor, $a->user)->status)->toBe(AccountStatus::Active)
            ->and($review->reject($supervisor, $b->user, 'no')->status)->toBe(AccountStatus::Rejected)
            ->and(fn () => $review->approve($supervisor, $a->user->refresh()))->toThrow(ValidationException::class)
            ->and(fn () => $review->reject($supervisor, $b->user->refresh()))->toThrow(ValidationException::class);
    });
});

describe('CreateCenterTeacherAction', function (): void {
    it('adds an active teacher to the center', function (): void {
        $center = app(RegisterCenterAction::class)->execute(['name' => 'O', 'mobile' => '01000000015', 'email' => 'u01000000015@lms.test', 'password' => 'Password123!']);
        app(ReviewPendingAccountAction::class)->approve(unitSupervisor(), $center->user);

        $teacher = app(CreateCenterTeacherAction::class)->execute($center->user->refresh(), $center, [
            'name' => 'CT', 'mobile' => '01000000016', 'email' => 'u01000000016@lms.test', 'password' => 'Password123!', 'subject_ar' => 'كيمياء',
        ]);

        expect($teacher->center_id)->toBe($center->id)
            ->and($teacher->user->status)->toBe(AccountStatus::Active);
    });
});

describe('CreateStudentAction', function (): void {
    it('creates a student login with a slug and a generated password', function (): void {
        $teacher = unitTeacher();
        $result = app(CreateStudentAction::class)->execute($teacher->user, ['name' => 'Omar Ali', 'parent_mobile' => '0110', 'sibling_group_code' => 'FAM']);

        expect($result['slug'])->toBe('omar-ali')
            ->and(strlen($result['password']))->toBeGreaterThanOrEqual(8)
            ->and($result['student']->teacher_id)->toBe($teacher->id)
            ->and($result['student']->sibling_group_code)->toBe('FAM')
            ->and($result['student']->user->role)->toBe(UserRole::Student);
    });

    it('respects the max_students plan limit with 402', function (): void {
        $teacher = unitTeacher(unitPlan(['max_students' => 1]));
        unitStudent($teacher);

        expect(fn () => unitStudent($teacher))->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(402));
    });

    it('does not limit accounts that never had a subscription', function (): void {
        $teacher = unitTeacher(false);

        unitStudent($teacher);
        unitStudent($teacher);
        expect($teacher->students()->count())->toBe(2);
    });
});

describe('CreateGuardianAction', function (): void {
    it('creates a guardian linked to the student', function (): void {
        $teacher = unitTeacher();
        $student = unitStudent($teacher);

        $result = app(CreateGuardianAction::class)->execute($teacher->user, $student, 'Parent');

        expect($result['slug'])->toBeString()
            ->and($result['password'])->toBeString()
            ->and($student->guardians()->count())->toBe(1);
    });
});
