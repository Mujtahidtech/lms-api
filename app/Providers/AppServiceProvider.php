<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Domain\Academics\Policies\GuardianPolicy;
use App\Domain\Academics\Policies\StudentPolicy;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Domain\Tenancy\Policies\CenterPolicy;
use App\Domain\Tenancy\Policies\TeacherPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(15)->by($request->ip()));

        Gate::policy(Center::class, CenterPolicy::class);
        Gate::policy(Teacher::class, TeacherPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Guardian::class, GuardianPolicy::class);
    }
}
