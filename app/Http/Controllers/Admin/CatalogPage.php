<?php

namespace App\Http\Controllers\Admin;

use App\Http\Resources\Admin\CatalogProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogPage
{
    public static function render(string $kind, ?string $mode = null, Product|array|null $record = null): View
    {
        $standalone = $kind === 'brands' && $mode !== null;

        return view('admin.catalog.index', [
            'title' => $standalone ? __('catalog.'.($mode === 'create' ? 'new' : 'update').'.brands') : __(match ($kind) { 'brands' => 'catalog.manage_brands', 'categories' => 'catalog.manage_categories', 'units' => 'catalog.manage_units', default => "catalog.{$kind}" }),
            'catalog' => [
                'kind' => $kind,
                'mode' => $mode,
                'standalone' => $standalone,
                'saved' => $kind === 'brands' && $mode === null && session()->pull('catalog_brand_saved', false),
                'initial' => $record instanceof Product ? (new CatalogProductResource($record->load(['brand', 'categories', 'catalogUnit'])))->resolve() : $record,
                'locale' => app()->getLocale(),
                'riyalSymbol' => asset('images/saudi-riyal.svg'),
                'defaultLocale' => config('localization.default'),
                'locales' => config('localization.supported'),
                'labels' => __('catalog'),
                'brandFieldLabels' => $kind === 'brands' ? collect(config('localization.supported'))->mapWithKeys(fn ($locale) => [
                    $locale => collect(['name', 'required_locale', 'optional_locale'])->mapWithKeys(fn ($key) => [
                        $key => __("catalog.{$key}", [], $locale),
                    ])->all(),
                ])->all() : [],
                'permissions' => collect(['view', 'create', 'edit', 'delete'])->mapWithKeys(fn ($action) => [$action => Gate::allows("catalog.{$kind}.{$action}")]),
                'relatedProducts' => in_array($kind, ['brands', 'categories', 'units'], true) && Gate::allows('catalog.products.view')
                    ? ['url' => route('admin.products.index')]
                    : null,
                'urls' => [
                    'index' => route("admin.{$kind}.index"),
                    'categories' => route('admin.categories.options'),
                    'brands' => route('admin.brands.options'),
                    'units' => route('admin.units.options'),
                ],
            ],
        ]);
    }
}
