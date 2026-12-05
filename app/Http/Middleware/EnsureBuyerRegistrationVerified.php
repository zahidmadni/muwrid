<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBuyerRegistrationVerified
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->needsRegistrationVerification() && ! $request->routeIs('buyer.verification.*', 'logout', 'language.switch')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('buyer-verification.required'),
                    'verification_url' => route('buyer.verification.show'),
                ], 403);
            }

            return to_route('buyer.verification.show');
        }

        return $next($request);
    }
}
