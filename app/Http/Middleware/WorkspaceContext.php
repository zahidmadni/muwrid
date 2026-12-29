<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WorkspaceContext
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            $user->load('company');
            if (! $user->company && ($user->vendor()->exists() || $user->vendorMembership()->exists())) {
                if ($request->routeIs('subscription', 'workspace.legacy.subscription')) {
                    return to_route('dashboard');
                }
                abort_if($request->routeIs('subscription.*'), 403);

                return $next($request);
            }
            abort_unless($user->company, 403, __('Your account has no workspace.'));
            setPermissionsTeamId($user->company_id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
        self::attachViewContext($request);
        try {
            return $next($request);
        } finally {
            setPermissionsTeamId(null);
        }
    }

    public static function attachViewContext(Request $request): void
    {
        $account = $request->user();
        $vendor = $request->attributes->get('catalogueVendor') ?? $account?->vendor ?? $account?->vendorMembership?->vendor;
        $vendorRole = $request->attributes->get('catalogueVendorRole')
            ?? ($account && $vendor ? ($account->vendorMembership?->role ?? 'admin') : null);
        $platformArea = ! $vendor && ($request->routeIs('admin.*')
            || ($request->routeIs('dashboard', 'notifications', 'pickups.*') && $account?->canAccessPlatform())
            || ($request->routeIs('orders', 'orders.show') && $account?->canAccessPlatform() && ! $account->usesBuyerOrders()));
        $vendorArea = (bool) $vendor && ! $platformArea;
        $buyerArea = ! $platformArea && ! $vendorArea;
        $courierArea = $platformArea && (bool) $account?->isCourier();
        $roleLabel = match (true) {
            $courierArea => __('pickups.driver'),
            $platformArea => $account?->can('permissions.manage') ? __('dashboard.platform_admin') : ($account?->getRoleNames()->implode(', ') ?: __('platform-access.staff')),
            $vendorArea => __('vendors.role_'.$vendorRole),
            default => \App\Support\UiText::role($account?->getRoleNames()->first() ?? 'Member'),
        };

        $request->attributes->set('workspaceViewContext', compact(
            'account', 'vendor', 'vendorRole', 'platformArea', 'vendorArea', 'buyerArea', 'roleLabel', 'courierArea'
        ));
    }
}
