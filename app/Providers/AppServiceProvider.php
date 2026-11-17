<?php

namespace App\Providers;

use App\Models\Lms\Course as LmsCourse;
use App\Models\User;
use App\Policies\LmsCoursePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();

        Gate::policy(LmsCourse::class, LmsCoursePolicy::class);
        Gate::policy(\App\Models\Atheer\Project::class, \App\Policies\AtheerProjectPolicy::class);

        // Account management is for administrators only.
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin() && $user->is_active);

        // Editing public pages (the marketing home page). Admins for now.
        Gate::define('manage-site', fn (User $user): bool => $user->isAdmin() && $user->is_active);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
