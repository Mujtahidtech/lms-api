<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RegisterIndependentTeacherAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Register a standalone independent teacher in pending status awaiting supervisor approval.
     *
     * @param  array{name: string, email: string, mobile?: ?string, password: string, governorate_ar?: ?string, governorate_en?: ?string, locale?: ?string, subject_ar?: ?string, subject_en?: ?string, grade_levels_ar?: ?list<string>, grade_levels_en?: ?list<string>, approx_students_count?: ?int}  $data
     */
    public function execute(array $data): Teacher
    {
        return DB::transaction(function () use ($data): Teacher {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => isset($data['mobile']) && $data['mobile'] !== '' ? trim($data['mobile']) : null,
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'governorate_ar' => $data['governorate_ar'] ?? null,
                'governorate_en' => $data['governorate_en'] ?? null,
                'locale' => $data['locale'] ?? 'ar',
                'role' => UserRole::Teacher,
                'status' => AccountStatus::Pending,
            ]);

            $this->roles->assignRole($user, UserRole::Teacher);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'center_id' => null,
                'is_independent' => true,
                'subject_ar' => isset($data['subject_ar']) ? trim($data['subject_ar']) : null,
                'subject_en' => isset($data['subject_en']) ? trim($data['subject_en']) : null,
                'grade_levels_ar' => $data['grade_levels_ar'] ?? [],
                'grade_levels_en' => $data['grade_levels_en'] ?? [],
                'approx_students_count' => $data['approx_students_count'] ?? null,
            ]);

            activity('tenancy')
                ->causedBy($user)
                ->performedOn($teacher)
                ->event('teacher.independent_registered')
                ->log('Independent teacher registered and awaiting supervisor approval.');

            return $teacher->load('user');
        });
    }
}
