<?php

namespace App\Models\Concerns;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

trait HasCatalogTranslations
{
    public function catalogText(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $default = config('localization.default');
        $fallback = config('app.fallback_locale');
        $translations = $this->translations ?? [];
        $base = $this instanceof Product && in_array($field, ['name', 'description'], true)
            ? $this->getAttribute($field)
            : null;

        return ($locale === $default ? $base : null)
            ?? $translations[$locale][$field]
            ?? ($fallback === $default ? $base : null)
            ?? $translations[$fallback][$field]
            ?? $base
            ?? $translations[$default][$field]
            ?? collect($translations)->pluck($field)->filter()->first();
    }

    public function scopeOrderByCatalogName(Builder $query): Builder
    {
        $grammar = $query->getQuery()->getGrammar();
        $locales = array_unique([app()->getLocale(), config('app.fallback_locale'), config('localization.default')]);
        $columns = array_map(fn ($locale) => $this instanceof Product && $locale === config('localization.default')
            ? $grammar->wrap('name')
            : $grammar->wrap("translations->{$locale}->name"), $locales);
        $columns[] = $this instanceof Product ? $grammar->wrap('name') : "''";

        return $query->orderByRaw('COALESCE('.implode(', ', $columns).')')->orderBy('id');
    }

    public function scopeMatchingCatalogText(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $query) use ($term) {
            foreach (config('localization.supported') as $locale) {
                $query->orWhere("translations->{$locale}->name", 'like', "%{$term}%")
                    ->orWhere("translations->{$locale}->slug", 'like', "%{$term}%");
            }
            if ($this instanceof Product) {
                $query->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%");
            }
        });
    }
}
