<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSubscription
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->company->hasAccess()) {
            return redirect()->route('subscription')->with('error', $request->user()->company->is_suspended ? __('Your workspace is suspended. Contact the platform administrator.') : __('Your trial or subscription has ended. Choose a plan to continue.'));
        }

        return $next($request);
    }
}
