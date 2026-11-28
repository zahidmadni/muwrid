<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $urlLocale = $request->route('siteLocale');
        $preferred = $request->session()->get('locale', $request->cookie('locale', config('localization.default')));
        $locale = $urlLocale ?? (in_array($preferred, config('localization.supported'), true) ? $preferred : config('localization.default'));

        App::setLocale($locale);
        Carbon::setLocale($locale);
        URL::defaults(['siteLocale' => $locale]);

        if ($urlLocale !== null) {
            $request->session()->put('locale', $locale);
            // The prefix is routing context and must not shift controller arguments.
            $request->route()->forgetParameter('siteLocale');
        }

        return $next($request);
    }
}
