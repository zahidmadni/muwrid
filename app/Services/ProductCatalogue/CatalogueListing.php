<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CatalogueListing
{
    public static function scope(Request $request): Builder
    {
        $vendor = $request->attributes->get('catalogueVendor');

        return Product::query()->when($vendor, fn (Builder $query) => $query->where('vendor_id', $vendor->id));
    }

    public static function canSeeCost(Request $request): bool
    {
        return $request->attributes->has('catalogueVendor') || $request->user()->can('catalogue.vendor-cost');
    }

    public static function rules(): array
    {
        $rules = [
            'status' => ['nullable', Rule::in([...ProductWorkflow::APPROVALS, 'suspended', 'inactive'])],
            'sort' => ['nullable', Rule::in(['id', 'name', 'price', 'stock', 'updated_at', 'approval_status'])],
            'direction' => 'nullable|in:asc,desc', 'per_page' => 'nullable|in:25,50,100',
            'type' => 'nullable|in:simple,variants', 'stock_state' => 'nullable|in:in,low,out',
            'quality' => 'nullable|in:with_images,without_images,with_barcode,without_barcode,incomplete',
            'vat' => 'nullable|integer|min:0|max:10000',
        ];
        foreach (['vendor', 'brand', 'category', 'subcategory', 'unit'] as $field) {
            $rules[$field.'_id'] = 'nullable|integer|min:1';
            $rules[$field.'_ids'] = 'nullable|array|list|max:50';
            $rules[$field.'_ids.*'] = 'required|integer|distinct|min:1';
        }
        foreach (['q', 'name', 'sku', 'vendor_sku', 'barcode', 'attribute'] as $field) {
            $rules[$field] = 'nullable|string|max:160';
        }
        foreach (['available', 'out_of_stock', 'published'] as $field) {
            $rules[$field] = 'nullable|boolean';
        }
        foreach (['min', 'max'] as $bound) {
            foreach (['price', 'cost'] as $field) {
                $rules[$field.'_'.$bound] = 'nullable|regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/';
            }
            $rules['stock_'.$bound] = 'nullable|integer|min:0|max:4294967295';
            $rules['margin_'.$bound] = 'nullable|numeric|min:-100000|max:100';
        }
        foreach (['created', 'updated'] as $field) {
            foreach (['from', 'to'] as $bound) {
                $rules[$field.'_'.$bound] = 'nullable|date_format:Y-m-d';
            }
        }

        return $rules;
    }

    public static function filters(Request $request, array $extra = []): array
    {
        $filters = $request->validate(self::rules() + $extra);
        foreach (['cost_min', 'cost_max', 'margin_min', 'margin_max'] as $field) {
            abort_if(isset($filters[$field]) && ! self::canSeeCost($request), 403);
        }

        return $filters;
    }

    public static function stock(Builder $query): string
    {
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            return "CASE WHEN products.variants IS NULL THEN products.stock_quantity ELSE (
                SELECT SUM(json_extract(products.variant_stock, '$.\"' || json_extract(row.value, '$.id') || '\"'))
                FROM json_each(products.variants) AS row WHERE json_extract(row.value, '$.enabled') = 1
            ) END";
        }

        return "CASE WHEN products.variants IS NULL THEN products.stock_quantity ELSE (
            SELECT SUM(CAST(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(products.variant_stock, CONCAT('$.\"', v.variant_id, '\"'))), 'null') AS UNSIGNED))
            FROM JSON_TABLE(products.variants, '$[*]' COLUMNS (variant_id VARCHAR(36) PATH '$.id', enabled BOOLEAN PATH '$.enabled')) AS v
            WHERE v.enabled = 1
        ) END";
    }

    public static function apply(Builder $query, array $filters): Builder
    {
        $query->when($filters['q'] ?? null, fn ($products, $term) => $products->where(fn ($matches) =>
            $matches->matchingCatalogText($term)->orWhereLike('vendor_sku', "%{$term}%")->orWhereLike('barcode', "%{$term}%")));
        foreach (['name', 'sku', 'vendor_sku', 'barcode'] as $field) {
            if (isset($filters[$field])) {
                $term = '%'.$filters[$field].'%';
                $query->where(fn ($matches) => $field === 'name'
                    ? $matches->whereLike('name', $term)->orWhereLike('translations->en->name', $term)->orWhereLike('translations->ar->name', $term)
                    : $matches->whereLike($field, $term));
            }
        }
        foreach (['vendor', 'brand', 'category', 'subcategory', 'unit'] as $field) {
            $ids = $filters[$field.'_ids'] ?? (isset($filters[$field.'_id']) ? [$filters[$field.'_id']] : []);
            if ($ids) {
                if ($field === 'category' && isset($filters['category_id'])) {
                    $query->whereHas('categories', fn ($categories) => $categories->whereKey($ids));
                } else {
                    $query->whereIn($field === 'category' ? 'primary_category_id' : $field.'_id', $ids);
                }
            }
        }
        foreach (['available' => 'available', 'published' => 'active', 'vat' => 'vat_basis_points'] as $field => $column) {
            if (isset($filters[$field])) {
                $query->where($column, $filters[$field]);
            }
        }
        if (isset($filters['status'])) {
            $query->where(in_array($filters['status'], ['suspended', 'inactive'], true) ? 'operational_status' : 'approval_status', $filters['status']);
        }
        if (isset($filters['type'])) {
            $query->whereNull('variants', not: $filters['type'] === 'variants');
        }
        $stock = self::stock($query);
        $stockState = ($filters['out_of_stock'] ?? false) ? 'out' : ($filters['stock_state'] ?? null);
        match ($stockState) {
            'out' => $query->whereRaw("({$stock}) = 0"),
            'low' => $query->whereRaw("({$stock}) BETWEEN 1 AND ?", [config('product_catalogue.low_stock', 10)]),
            'in' => $query->whereRaw("({$stock}) > 0"),
            default => null,
        };
        foreach (['min' => '>=', 'max' => '<='] as $bound => $operator) {
            foreach (['price' => 'price', 'cost' => 'vendor_cost', 'stock' => $stock, 'margin' => '100.0 * (price - vendor_cost) / NULLIF(price, 0)'] as $field => $column) {
                if (isset($filters[$field.'_'.$bound])) {
                    $value = $filters[$field.'_'.$bound];
                    $value = in_array($field, ['price', 'cost'], true) ? ProductInput::cents($value) : ($field === 'stock' ? (int) $value : (float) $value);
                    $query->whereRaw("({$column}) {$operator} CAST(? AS DECIMAL(20, 6))", [$value]);
                }
            }
        }
        foreach (['created', 'updated'] as $field) {
            if (isset($filters[$field.'_from'])) {
                $query->where($field.'_at', '>=', $filters[$field.'_from'].' 00:00:00');
            }
            if (isset($filters[$field.'_to'])) {
                $query->where($field.'_at', '<', \Illuminate\Support\Carbon::parse($filters[$field.'_to'])->addDay()->startOfDay());
            }
        }
        $hasImage = fn ($products) => $products->where(fn ($group) => $group->whereNotNull('image_path')->where('image_path', '<>', ''))
            ->orWhere(fn ($gallery) => $gallery->whereNotNull('gallery_ids')->whereJsonLength('gallery_ids', '>', 0));
        match ($filters['quality'] ?? null) {
            'with_images' => $query->where($hasImage),
            'without_images' => $query->whereNot($hasImage),
            'with_barcode' => $query->whereNotNull('barcode')->where('barcode', '<>', ''),
            'without_barcode' => $query->where(fn ($products) => $products->whereNull('barcode')->orWhere('barcode', '')),
            'incomplete' => $query->where(fn ($products) => $products->whereNull('primary_category_id')->orWhereNull('unit_id')
                ->orWhere('name', '')->orWhereNull('translations->ar->name')->orWhereNull('translations->ar->description')
                ->orWhereNull('translations->en->description')),
            default => null,
        };
        if (isset($filters['attribute'])) {
            $expression = $query->getConnection()->getDriverName() === 'sqlite'
                ? "EXISTS (SELECT 1 FROM json_each(products.variants) v, json_each(v.value, '$.options') o WHERE LOWER(json_extract(o.value, '$.name')) LIKE LOWER(?) OR LOWER(json_extract(o.value, '$.value')) LIKE LOWER(?))"
                : "EXISTS (SELECT 1 FROM JSON_TABLE(products.variants, '$[*].options[*]' COLUMNS (option_name VARCHAR(60) PATH '$.name', option_value VARCHAR(60) PATH '$.value')) o WHERE LOWER(o.option_name) LIKE LOWER(?) OR LOWER(o.option_value) LIKE LOWER(?))";
            $term = '%'.$filters['attribute'].'%';
            $query->whereRaw($expression, [$term, $term]);
        }

        return $query;
    }

    public static function order(Builder $query, array $filters): Builder
    {
        $direction = $filters['direction'] ?? 'desc';
        $sort = $filters['sort'] ?? 'id';
        if ($sort === 'stock') {
            return $query->orderByRaw('('.self::stock($query).') '.$direction)->orderByDesc('id');
        }
        if ($sort === 'name') {
            $locale = app()->getLocale();
            return $query->orderBy("translations->{$locale}->name", $direction)->orderBy('name', $direction)->orderByDesc('id');
        }

        return $query->orderBy($sort, $direction)->orderByDesc('id');
    }
}
