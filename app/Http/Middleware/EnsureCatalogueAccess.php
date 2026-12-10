<?php

namespace App\Http\Middleware;

use App\Services\PlatformAccess;
use Closure;
use Illuminate\Http\Request;

class EnsureCatalogueAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user, 403);

        if (! $user->canAccessPlatform()) {
            $membership = $user->vendorMembership;
            $vendor = $user->vendor ?? $membership?->vendor;
            abort_unless($vendor && $vendor->status === 'active' && ! $vendor->portal_setup_pending && $vendor->account?->is_active, 403);

            $request->attributes->set('catalogueVendor', $vendor);
            $request->attributes->set('catalogueVendorRole', $user->id === $vendor->user_id ? 'admin' : $membership?->role);
        }

        if ($request->attributes->has('catalogueVendor')) {
            $path = trim($request->path(), '/');
            $vendorAdmin = $request->attributes->get('catalogueVendorRole') === 'admin';
            $adminOnly = str_contains($path, '/approval-policy')
                || str_contains($path, '/products/create')
                || str_contains($path, '/products/bulk')
                || str_ends_with($path, '/products/selected')
                || str_contains($path, '/products/') && str_ends_with($path, '/edit')
                || str_contains($path, '/review')
                || str_contains($path, '/imports');
            abort_if($adminOnly && ! $vendorAdmin, 403);
            abort_if(str_contains($path, '/approval-policy') || str_contains($path, '/products/bulk')
                || str_ends_with($path, '/products/selected') || str_contains($path, '/review'), 403);

            return $next($request);
        }

        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        try {
            abort_unless($user->can('catalog.products.view'), 403);
            $path = trim($request->path(), '/');
            $ability = match (true) {
                str_contains($path, '/products/create') || ($request->isMethod('post') && str_ends_with($path, '/products')) => 'catalog.products.create',
                str_contains($path, '/products/') && str_contains($path, '/edit') => 'catalog.products.edit',
                str_ends_with($path, '/products/selected') => 'catalog.products.delete',
                str_contains($path, '/approval-policy') => 'catalogue.settings',
                str_contains($path, '/products/bulk-control') => 'catalogue.suspend',
                default => null,
            };
            abort_if($ability && ! $user->can($ability), 403);

            return $next($request);
        } finally {
            setPermissionsTeamId($previous);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
