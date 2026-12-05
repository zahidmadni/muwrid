<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureVendorCatalogue
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $membership = $user->vendorMembership;
        $vendor = $user->vendor ?? $membership?->vendor;
        abort_unless($vendor && $vendor->status === 'active' && ! $vendor->portal_setup_pending && $vendor->account?->is_active, 403);

        $request->attributes->set('catalogueVendor', $vendor);
        $request->attributes->set('catalogueVendorRole', $user->id === $vendor->user_id ? 'admin' : $membership?->role);

        return $next($request);
    }
}
