<?php

namespace App\Services;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogRules
{
    public static function translationRules(bool $required, int $descriptionLimit): array
    {
        $locales = config('localization.supported');
        $rules = ['translations' => [$required ? 'required' : 'sometimes', 'array:'.implode(',', $locales)]];
        foreach ($locales as $locale) {
            $base = "translations.{$locale}";
            $isDefault = $locale === config('localization.default');
            $rules[$base] = [$required && $isDefault ? 'required' : 'sometimes', 'array:name,slug,description,seo_title,seo_description'];
            $rules["{$base}.name"] = [$required && $isDefault ? 'required' : 'nullable', 'string', 'max:200'];
            $rules["{$base}.slug"] = ['nullable', 'string', 'max:160', 'regex:/\A[\pL\pM\pN]+(?:-[\pL\pM\pN]+)*\z/u'];
            $rules["{$base}.description"] = ['nullable', 'string', "max:{$descriptionLimit}"];
            $rules["{$base}.seo_title"] = ['nullable', 'string', 'max:160'];
            $rules["{$base}.seo_description"] = ['nullable', 'string', 'max:320'];
        }

        return $rules;
    }

    public static function attributes(): array
    {
        $attributes = [];
        foreach (config('localization.supported') as $locale) {
            foreach (['name', 'slug', 'description', 'seo_title', 'seo_description'] as $field) {
                $attributes["translations.{$locale}.{$field}"] = __('catalog.'.$field).' ('.__("catalog.locales.{$locale}").')';
            }
        }
        foreach (['name', 'sku', 'category', 'description', 'price', 'stock_quantity', 'unit', 'unit_id', 'illustration', 'color', 'active', 'image', 'remove_image', 'brand_id', 'category_ids', 'parent_id', 'sort_order'] as $field) {
            $attributes[$field] = __('catalog.'.$field);
        }

        return $attributes;
    }

    // Acquire inside the transaction before reading hierarchy or relationship state.
    public static function lock(): void
    {
        DB::table('catalog_write_lock')->where('id', 1)->update(['marker' => DB::raw('CASE WHEN marker = 0 THEN 1 ELSE 0 END')]);
    }

    public static function validateSlugs(Model $record, array $translations): array
    {
        foreach ($translations as $locale => &$fields) {
            $fields = array_filter($fields, fn ($value) => $value !== null && $value !== '');
            if (! isset($fields['slug'])) {
                continue;
            }
            $fields['slug'] = mb_strtolower($fields['slug']);
            $query = $record->newQuery();
            if ($record instanceof CatalogBrand || $record instanceof CatalogCategory || $record instanceof CatalogUnit) {
                $query->withTrashed();
            }
            if ($query->whereKeyNot($record->getKey() ?? 0)
                ->where("translations->{$locale}->slug", $fields['slug'])->exists()) {
                throw ValidationException::withMessages(["translations.{$locale}.slug" => __('catalog.slug_taken')]);
            }
        }

        return $translations;
    }
}
