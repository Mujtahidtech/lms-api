<?php

declare(strict_types=1);

namespace App\Domain\Academics\Actions;

use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use App\Support\Access;
use App\Support\PasswordGenerator;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateStudentAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Create a student account from the dashboard and generate login slug + password.
     *
     * @param  array{name: string, mobile?: ?string, email?: ?string, parent_mobile: string, teacher_id?: ?string, center_id?: ?string, sibling_group_code?: ?string}  $data
     * @return array{student: Student, slug: string, password: string}
     */
    public function execute(User $actor, array $data): array
    {
        [$centerId, $teacherId] = $this->resolveOwnership($actor, $data);

        $subscriber = Access::subscriberFor($centerId, $teacherId);
        if ($subscriber !== null) {
            $count = Student::query()->where($centerId ? 'center_id' : 'teacher_id', $centerId ?? $teacherId)->count();
            app(SubscriptionService::class)->assertWithinLimit($subscriber, 'max_students', $count);
        }

        return DB::transaction(function () use ($actor, $data, $centerId, $teacherId): array {
            $name = trim($data['name']);
            $slug = SlugGenerator::uniqueUserSlug($name);
            $plainPassword = PasswordGenerator::generate();

            $user = User::create([
                'name' => $name,
                'slug' => $slug,
                'mobile' => isset($data['mobile']) && $data['mobile'] !== '' ? trim($data['mobile']) : null,
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim($data['email'])) : null,
                'password' => $plainPassword,
                'role' => UserRole::Student,
                'status' => AccountStatus::Active,
            ]);

            $this->roles->assignRole($user, UserRole::Student);

            $student = Student::create([
                'user_id' => $user->id,
                'center_id' => $centerId,
                'teacher_id' => $teacherId,
                'parent_mobile' => trim($data['parent_mobile']),
                'sibling_group_code' => isset($data['sibling_group_code']) && $data['sibling_group_code'] !== '' ? trim($data['sibling_group_code']) : null,
                'created_by' => $actor->id,
            ]);

            activity('academics')
                ->causedBy($actor)
                ->performedOn($student)
                ->withProperties(['center_id' => $centerId, 'teacher_id' => $teacherId])
                ->event('student.created')
                ->log('Student created from dashboard.');

            return [
                'student' => $student->load(['user', 'center', 'teacher.user']),
                'slug' => $slug,
                'password' => $plainPassword,
            ];
        });
    }

    /**
     * @param  array{teacher_id?: ?string, center_id?: ?string}  $data
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveOwnership(User $actor, array $data): array
    {
        if ($actor->role === UserRole::Assistant) {
            return Access::ownership($actor, $data['teacher_id'] ?? null, teacherRequired: true);
        }

        if ($actor->role === UserRole::Teacher) {
            $teacher = $actor->teacher;
            if (! $teacher) {
                throw ValidationException::withMessages(['actor' => ['Teacher profile is missing.']]);
            }

            return [$teacher->center_id, $teacher->id];
        }

        if ($actor->role === UserRole::Center) {
            $center = $actor->center;
            if (! $center) {
                throw ValidationException::withMessages(['actor' => ['Center profile is missing.']]);
            }

            $teacherId = $data['teacher_id'] ?? null;
            if (! is_string($teacherId) || $teacherId === '') {
                throw ValidationException::withMessages(['teacher_id' => ['Teacher is required when creating a student from a center.']]);
            }

            $teacher = Teacher::query()
                ->whereKey($teacherId)
                ->where('center_id', $center->id)
                ->first();

            if (! $teacher) {
                throw ValidationException::withMessages(['teacher_id' => ['The selected teacher does not belong to this center.']]);
            }

            return [$center->id, $teacher->id];
        }

        // Supervisor path
        $centerId = isset($data['center_id']) && $data['center_id'] !== '' ? $data['center_id'] : null;
        $teacherId = isset($data['teacher_id']) && $data['teacher_id'] !== '' ? $data['teacher_id'] : null;

        if ($centerId !== null && ! Center::query()->whereKey($centerId)->exists()) {
            throw ValidationException::withMessages(['center_id' => ['Selected center does not exist.']]);
        }

        if ($teacherId !== null) {
            $teacher = Teacher::query()->find($teacherId);
            if (! $teacher) {
                throw ValidationException::withMessages(['teacher_id' => ['Selected teacher does not exist.']]);
            }
            if ($centerId !== null && $teacher->center_id !== $centerId) {
                throw ValidationException::withMessages(['teacher_id' => ['The selected teacher does not belong to the specified center.']]);
            }
            $centerId ??= $teacher->center_id;
        }

        if ($centerId === null && $teacherId === null) {
            throw ValidationException::withMessages(['teacher_id' => ['Either teacher_id or center_id is required.']]);
        }

        return [$centerId, $teacherId];
    }
}
