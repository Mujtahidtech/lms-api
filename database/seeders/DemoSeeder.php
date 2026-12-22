<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Academics\Actions\CreateGuardianAction;
use App\Domain\Academics\Actions\CreateStudentAction;
use App\Domain\Identity\Actions\RegisterSupervisorAction;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Domain\Tenancy\Actions\RegisterIndependentTeacherAction;
use App\Domain\Tenancy\Actions\ReviewPendingAccountAction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local demo data: a supervisor, an approved independent teacher on the Pro plan, and two sibling students with a guardian.
 * Runs only in the local environment. Credentials are printed to the console, not stored anywhere.
 */
class DemoSeeder extends Seeder
{
    public function run(
        RegisterSupervisorAction $supervisors,
        RegisterIndependentTeacherAction $teachers,
        ReviewPendingAccountAction $review,
        SubscriptionService $subscriptions,
        CreateStudentAction $students,
        CreateGuardianAction $guardians,
    ): void {
        if (! app()->environment('local') || User::query()->where('email', 'supervisor@mujtahid.local')->exists()) {
            return;
        }

        $password = 'Password123!';
        $supervisor = $supervisors->execute(['name' => 'Demo Supervisor', 'email' => 'supervisor@mujtahid.local', 'password' => $password])['user'];

        $teacher = $teachers->execute([
            'name' => 'Demo Teacher', 'email' => 'teacher@mujtahid.local', 'mobile' => '01000000001', 'password' => $password, 'subject_ar' => 'رياضيات', 'subject_en' => 'Mathematics',
        ]);
        $review->approve($supervisor, $teacher->user);
        $subscriptions->grant($teacher->refresh(), Plan::query()->where('name_en', 'Pro')->firstOrFail(), '1m', null, $supervisor);

        $teacherUser = $teacher->user->refresh();
        $lines = ["supervisor@mujtahid.local / {$password}", "teacher@mujtahid.local / {$password}"];

        foreach (['Demo Student One', 'Demo Student Two'] as $name) {
            $created = $students->execute($teacherUser, ['name' => $name, 'parent_mobile' => '01100000001', 'sibling_group_code' => 'DEMO-FAM']);
            $lines[] = "student {$created['slug']} / {$created['password']}";
            $guardian ??= $guardians->execute($teacherUser, $created['student'], 'Demo Parent');
        }
        $lines[] = "guardian {$guardian['slug']} / {$guardian['password']}";

        $this->command?->info('Demo accounts:');
        foreach ($lines as $line) {
            $this->command?->line('  '.$line);
        }
    }
}
