<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AccountContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $middleware = match (true) {
            $user->canAccessPlatform() => EnsurePlatformAdmin::class,
            (bool) ($user->vendor ?? $user->vendorMembership) => EnsureCatalogueAccess::class,
            default => WorkspaceContext::class,
        };

        return app($middleware)->handle($request, $next);
    }
}
