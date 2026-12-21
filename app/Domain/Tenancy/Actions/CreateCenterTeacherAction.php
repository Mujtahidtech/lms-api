<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateCenterTeacherAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Create an active teacher belonging to a specific center.
     *
     * @param  array{name: string, mobile: string, email?: ?string, password: string, governorate?: ?string, subject: string, subject_en?: ?string, grade_levels?: ?list<string>}  $data
     */
    public function execute(User $actor, Center $center, array $data): Teacher
    {
        return DB::transaction(function () use ($actor, $center, $data): Teacher {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => trim($data['mobile']),
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim($data['email'])) : null,
                'password' => $data['password'],
                'governorate' => $data['governorate'] ?? $center->user?->governorate,
                'role' => UserRole::Teacher,
                'status' => AccountStatus::Active,
            ]);

            $this->roles->assignRole($user, UserRole::Teacher);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'center_id' => $center->id,
                'is_independent' => false,
                'subject' => trim($data['subject']),
                'subject_en' => $data['subject_en'] ?? null,
                'grade_levels' => $data['grade_levels'] ?? [],
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            activity('tenancy')
                ->causedBy($actor)
                ->performedOn($teacher)
                ->withProperties(['center_id' => $center->id])
                ->event('center.teacher_created')
                ->log('Center teacher created.');

            return $teacher->load(['user', 'center']);
        });
    }
}
