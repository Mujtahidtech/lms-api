<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Domain\Academics\Policies\GuardianPolicy;
use App\Domain\Academics\Policies\StudentPolicy;
use App\Domain\Assessments\Events\AssignmentGraded;
use App\Domain\Assessments\Events\ExamAttemptGraded;
use App\Domain\Chat\Live\JitsiProvider;
use App\Domain\Chat\Live\LiveProvider;
use App\Domain\Chat\Services\ChatService;
use App\Domain\Engagement\Listeners\SendAssessmentNotifications;
use App\Domain\Team\Events\GroupMembersChanged;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Domain\Tenancy\Policies\CenterPolicy;
use App\Domain\Tenancy\Policies\TeacherPolicy;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LiveProvider::class, JitsiProvider::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'user' => User::class,
            'center' => Center::class,
            'teacher' => Teacher::class,
            'student' => Student::class,
            'guardian' => Guardian::class,
        ]);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(15)->by($request->ip()));

        Event::listen(ExamAttemptGraded::class, [SendAssessmentNotifications::class, 'handleExam']);
        Event::listen(AssignmentGraded::class, [SendAssessmentNotifications::class, 'handleAssignment']);
        Event::listen(GroupMembersChanged::class, [ChatService::class, 'syncGroupConversation']);

        Gate::policy(Center::class, CenterPolicy::class);
        Gate::policy(Teacher::class, TeacherPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Guardian::class, GuardianPolicy::class);
    }
}
