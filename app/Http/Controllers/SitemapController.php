<?php

namespace App\Http\Controllers;

use App\Support\PublicPages;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        return response()->view('sitemaps.index', [
            'locales' => config('localization.supported'),
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function show(string $locale): Response
    {
        return response()->view('sitemaps.locale', [
            'locale' => $locale,
            'pages' => PublicPages::indexable(),
            'alternates' => PublicPages::alternateLocales(),
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
