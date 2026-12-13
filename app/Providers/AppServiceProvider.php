<?php

namespace App\Providers;

use App\Models\Procurement;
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
            $context = $request->attributes->get('workspaceViewContext');
            $account = $context['account'];
            $pending = match (true) {
                $context['vendorArea'] => Procurement::where('vendor_id', $context['vendor']->id)->whereNull('closed_at')->count(),
                $context['platformArea'] && $account->can('admin.orders') => Procurement::whereNull('closed_at')->whereNotNull('escalated_at')->count(),
                default => 0,
            };
            $view->with($context + [
                'pendingProcurements' => $pending,
                'notificationCount' => $pending + $account->unreadNotifications()->count(),
            ]);
        });

        Gate::define('catalog.lookup', [CatalogPolicy::class, 'lookup']);
        Gate::define('manage-platform-role', [PlatformRolePolicy::class, 'manage']);
        // Warehouse receiving (GRN): operations staff or dedicated warehouse staff.
        Gate::define('receive-goods', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', 'warehouse.receive']));
        Gate::define('view-orders', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', ...PlatformAccess::ORDERS]));
        Gate::define('deliver-orders', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', 'orders.deliver']));
        Gate::define('manage-pickups', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', 'pickups.manage']));
        Gate::define('pick-orders', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', 'warehouse.receive']));
        Gate::define('manage-deliveries', fn (User $user) => getPermissionsTeamId() === PlatformAccess::TEAM_ID
            && $user->canAny(['admin.orders', 'orders.deliver']));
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
