<?php

namespace App\Support;

use App\Services\HomepageContent;

class PublicPages
{
    public static function alternateLocales(): array
    {
        $supported = config('localization.supported');

        return array_combine($supported, $supported) + ['x-default' => config('localization.default')];
    }

    public static function indexable(): array
    {
        $industries = array_keys(array_filter(config('buying-guides'), fn (array $guide) => isset($guide['slug'])));

        return [
            'home', 'pricing', 'categories', 'industries', 'features', 'how-it-works', 'faq', 'help', 'terms', 'privacy-policy', 'return-policy',
            ...array_values(HomepageContent::INQUIRY_ROUTES),
            ...array_map(fn (string $sector) => 'industries.'.$sector, $industries),
        ];
    }
}
