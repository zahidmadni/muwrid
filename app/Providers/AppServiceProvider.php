<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\PlatformRolePolicy;
use App\Policies\CatalogPolicy;
use App\Services\PlatformAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        View::composer('layouts.app', function ($view): void {
            $request = request();
            if (! $request->attributes->has('workspaceViewContext')) {
                \App\Http\Middleware\WorkspaceContext::attachViewContext($request);
            }
            $view->with($request->attributes->get('workspaceViewContext'));
        });

        Gate::define('catalog.lookup', [CatalogPolicy::class, 'lookup']);
        Gate::define('manage-platform-role', [PlatformRolePolicy::class, 'manage']);
        Gate::define('view-platform-subscriptions', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.subscriptions', ...PlatformAccess::SUBSCRIPTIONS]));

        Gate::before(function (User $user, string $ability): ?bool {
            if (getPermissionsTeamId() === PlatformAccess::TEAM_ID
                && in_array($ability, PlatformAccess::PERMISSIONS, true)
                && $user->isPlatformAdmin()) {
                return true;
            }

            if (getPermissionsTeamId() === PlatformAccess::TEAM_ID
                && str_starts_with($ability, 'catalog.products.')
                && in_array($ability, PlatformAccess::CATALOG, true)
                && $user->hasPermissionTo('admin.products')) {
                return true;
            }

            return null;
        });

        RateLimiter::for('subscription-package-verification', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()->id)
            ->response(fn (Request $request, array $headers) => back()
                ->withInput($request->except('package_code'))
                ->withErrors(['package_code' => __('subscriptions.try_again_after', [
                    'seconds' => max(1, (int) ($headers['Retry-After'] ?? 1)),
                ])])
                ->withHeaders($headers)));

        Paginator::defaultView('components.pagination');
    }
}
