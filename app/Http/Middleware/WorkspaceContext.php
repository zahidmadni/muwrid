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
            abort_unless($user->company, 403, __('Your account has no workspace.'));
            setPermissionsTeamId($user->company_id);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
        try {
            return $next($request);
        } finally {
            setPermissionsTeamId(null);
        }
    }
}
