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
     * @param  array{name: string, mobile: string, email?: ?string, password: string, governorate?: ?string, subject: string, subject_en?: ?string, grade_levels?: ?list<string>, approx_students_count?: ?int}  $data
     */
    public function execute(array $data): Teacher
    {
        return DB::transaction(function () use ($data): Teacher {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => trim($data['mobile']),
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim($data['email'])) : null,
                'password' => $data['password'],
                'governorate' => $data['governorate'] ?? null,
                'role' => UserRole::Teacher,
                'status' => AccountStatus::Pending,
            ]);

            $this->roles->assignRole($user, UserRole::Teacher);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'center_id' => null,
                'is_independent' => true,
                'subject' => trim($data['subject']),
                'subject_en' => $data['subject_en'] ?? null,
                'grade_levels' => $data['grade_levels'] ?? [],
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
