<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Accounts created with a temporary password must choose their own before using anything else. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->password_change_required
            && ! $request->routeIs('password.change', 'password.change.update', 'buyer.verification.*', 'logout', 'language.switch')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('password-change.required'),
                    'password_change_url' => route('password.change'),
                ], 403);
            }

            return to_route('password.change');
        }

        return $next($request);
    }
}
