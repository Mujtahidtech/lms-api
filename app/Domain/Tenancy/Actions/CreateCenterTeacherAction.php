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
     * @param  array{name: string, email: string, mobile?: ?string, password: string, governorate_ar?: ?string, governorate_en?: ?string, subject_ar?: ?string, subject_en?: ?string, grade_levels_ar?: ?list<string>, grade_levels_en?: ?list<string>}  $data
     */
    public function execute(User $actor, Center $center, array $data): Teacher
    {
        return DB::transaction(function () use ($actor, $center, $data): Teacher {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => isset($data['mobile']) && $data['mobile'] !== '' ? trim($data['mobile']) : null,
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'governorate_ar' => $data['governorate_ar'] ?? $center->user?->governorate_ar,
                'governorate_en' => $data['governorate_en'] ?? $center->user?->governorate_en,
                'role' => UserRole::Teacher,
                'status' => AccountStatus::Active,
            ]);

            $this->roles->assignRole($user, UserRole::Teacher);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'center_id' => $center->id,
                'is_independent' => false,
                'subject_ar' => isset($data['subject_ar']) ? trim($data['subject_ar']) : null,
                'subject_en' => isset($data['subject_en']) ? trim($data['subject_en']) : null,
                'grade_levels_ar' => $data['grade_levels_ar'] ?? [],
                'grade_levels_en' => $data['grade_levels_en'] ?? [],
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
