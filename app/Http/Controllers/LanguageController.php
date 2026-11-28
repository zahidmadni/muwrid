<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LanguageController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(in_array($locale, config('localization.supported'), true), 404);
        $request->validate(['return_to' => 'nullable|string|max:2000']);
        $request->session()->put('locale', $locale);
        Cookie::queue(Cookie::forever('locale', $locale));

        $destination = $request->input('return_to') ?: route('home', ['siteLocale' => $locale], false);
        $path = rawurldecode(parse_url($destination, PHP_URL_PATH) ?: '');
        // Only return to this application, including its current filters and page number.
        if (! str_starts_with($destination, '/') || str_starts_with($destination, '//') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x1f\x7f]/', rawurldecode($destination))) {
            return redirect()->route('home', ['siteLocale' => $locale]);
        }

        try {
            $matched = Route::getRoutes()->match(Request::create($destination));
        } catch (HttpException) {
            return redirect()->route('home', ['siteLocale' => $locale]);
        }

        if ($matched->isFallback) {
            return redirect()->route('home', ['siteLocale' => $locale]);
        }

        $name = $matched->getName();
        if ($matched->parameter('siteLocale') || str_starts_with($name ?? '', 'legacy.')) {
            $name = str_starts_with($name, 'legacy.') ? substr($name, strlen('legacy.')) : $name;
            $pathParameters = array_intersect_key($matched->parametersWithoutNulls(), array_flip($matched->parameterNames()));
            $target = route($name, ['siteLocale' => $locale] + $pathParameters, false);
            $query = parse_url($destination, PHP_URL_QUERY);
            $fragment = parse_url($destination, PHP_URL_FRAGMENT);

            return redirect($target.($query !== null ? '?'.$query : '').($fragment !== null ? '#'.$fragment : ''));
        }

        return redirect($destination);
    }
}
