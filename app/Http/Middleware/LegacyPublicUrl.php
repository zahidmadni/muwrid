<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LegacyPublicUrl
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe()) {
            $locale = config('localization.default');
            $path = rtrim($request->getPathInfo(), '/');
            $query = $request->server('QUERY_STRING');

            return redirect('/'.$locale.$path.($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }
}
