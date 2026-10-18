<?php

namespace App\Providers;

use App\Models\AcademicAssignment;
use App\Models\Course;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Student;
use App\Observers\PeriodResultObserver;
use App\Observers\RecoveryObserver;
use App\Models\DisciplineResult;
use App\Policies\AcademicAssignmentPolicy;
use App\Policies\CoursePolicy;
use App\Policies\DisciplineResultPolicy;
use App\Policies\GuardianPolicy;
use App\Policies\InstitutionPolicy;
use App\Policies\PeriodResultPolicy;
use App\Policies\RotationGroupPolicy;
use App\Policies\SectionPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:4200'), '/');
            return "{$frontendUrl}/reset-password?token={$token}&email=" . urlencode($notifiable->getEmailForPasswordReset());
        });

        PeriodResult::observe(PeriodResultObserver::class);
        Recovery::observe(RecoveryObserver::class);

        Gate::policy(PeriodResult::class, PeriodResultPolicy::class);
        Gate::policy(Institution::class, InstitutionPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Guardian::class, GuardianPolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Section::class, SectionPolicy::class);
        Gate::policy(AcademicAssignment::class, AcademicAssignmentPolicy::class);
        Gate::policy(RotationGroup::class, RotationGroupPolicy::class);
        Gate::policy(DisciplineResult::class, DisciplineResultPolicy::class);
        Gate::policy(\App\Models\DisciplinePeriodResult::class, DisciplineResultPolicy::class);
    }
}
