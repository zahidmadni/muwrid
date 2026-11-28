<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\PlatformRolePolicy;
use App\Services\PlatformAccess;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        URL::defaults(['siteLocale' => config('localization.default')]);

        Gate::define('manage-platform-role', [PlatformRolePolicy::class, 'manage']);

        Gate::before(function (User $user, string $ability): ?bool {
            if (getPermissionsTeamId() === PlatformAccess::TEAM_ID
                && in_array($ability, PlatformAccess::PERMISSIONS, true)
                && $user->isPlatformAdmin()) {
                return true;
            }

            return null;
        });

        Paginator::defaultView('components.pagination');
    }
}
