<?php

namespace App\Http\Middleware;

use App\Services\PlatformAccess;
use Closure;
use Illuminate\Http\Request;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->canAccessPlatform(), 403, __('Platform administrator access is required.'));
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $request->user()->unsetRelation('roles')->unsetRelation('permissions');
        try {
            return $next($request);
        } finally {
            setPermissionsTeamId($previous);
            $request->user()->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
