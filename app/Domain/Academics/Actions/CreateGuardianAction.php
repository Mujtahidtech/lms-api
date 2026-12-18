<?php

declare(strict_types=1);

namespace App\Domain\Academics\Actions;

use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;
use App\Support\PasswordGenerator;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\DB;

final class CreateGuardianAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Create a guardian account linked to a student and generate login slug + password.
     *
     * @return array{guardian: Guardian, slug: string, password: string}
     */
    public function execute(User $actor, Student $student, string $name): array
    {
        return DB::transaction(function () use ($actor, $student, $name): array {
            $cleanName = trim($name);
            $slug = SlugGenerator::uniqueUserSlug($cleanName);
            $plainPassword = PasswordGenerator::generate();

            $user = User::create([
                'name' => $cleanName,
                'slug' => $slug,
                'password' => $plainPassword,
                'role' => UserRole::Guardian,
                'status' => AccountStatus::Active,
            ]);

            $this->roles->assignRole($user, UserRole::Guardian);

            $guardian = Guardian::create([
                'user_id' => $user->id,
                'created_by' => $actor->id,
            ]);

            $guardian->students()->attach($student->id);

            activity('academics')
                ->causedBy($actor)
                ->performedOn($guardian)
                ->withProperties(['student_id' => $student->id])
                ->event('guardian.created')
                ->log('Guardian created and linked to student.');

            return [
                'guardian' => $guardian->load(['user', 'students.user']),
                'slug' => $slug,
                'password' => $plainPassword,
            ];
        });
    }
}
