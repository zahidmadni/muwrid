<?php

namespace App\Services\ProductCatalogue;

use App\Models\CatalogCategory;
use App\Models\Product;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProductInput
{
    public const TEXT = ['name_en', 'name_ar', 'description_en', 'description_ar'];

    public static function rules(bool $vendor): array
    {
        $decimal = ['sometimes', 'nullable', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/'];
        $dimension = ['sometimes', 'nullable', 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,3})?\z/'];
        $rules = [
            'vendor_sku' => 'sometimes|nullable|string|max:100',
            'barcode' => ['bail', 'sometimes', 'nullable', 'string', 'max:64', self::barcodeRule()],
            'name_en' => 'sometimes|nullable|string|max:200',
            'name_ar' => 'sometimes|nullable|string|max:200',
            'description_en' => 'sometimes|nullable|string|max:2000',
            'description_ar' => 'sometimes|nullable|string|max:2000',
            'primary_category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_categories', 'id')->withoutTrashed()],
            'subcategory_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_categories', 'id')->withoutTrashed()],
            'brand_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_brands', 'id')->withoutTrashed()],
            'unit_id' => ['sometimes', 'nullable', 'integer', Rule::exists('catalog_units', 'id')->withoutTrashed()],
            'vendor_cost' => $decimal,
            'price' => $decimal,
            'stock_quantity' => 'sometimes|nullable|integer|min:0|max:4294967295',
            'available' => 'sometimes|boolean',
            'minimum_order' => 'sometimes|required|integer|min:1|max:1000000',
            'units_per_carton' => 'sometimes|nullable|integer|min:1|max:4294967295',
            'gallery_ids' => 'sometimes|array|max:8',
            'gallery_ids.*' => 'required|integer|distinct',
            'vendor_remarks' => 'sometimes|nullable|string|max:2000',
            'weight_kg' => $dimension,
            'length_cm' => $dimension,
            'width_cm' => $dimension,
            'height_cm' => $dimension,
        ];

        return $rules + ProductVariants::rules($vendor) + ($vendor ? [
            'sku' => 'prohibited', 'vendor_id' => 'prohibited', 'vat_basis_points' => 'prohibited',
            'admin_notes' => 'prohibited', 'tags' => 'prohibited', 'approval_status' => 'prohibited', 'active' => 'prohibited',
            'operational_status' => 'prohibited',
        ] : [
            'sku' => 'sometimes|nullable|string|max:100',
            'vendor_id' => 'sometimes|nullable|integer|exists:vendors,id',
            'vat_basis_points' => 'sometimes|required|integer|min:0|max:10000',
            'admin_notes' => 'sometimes|nullable|string|max:4000',
            'tags' => 'sometimes|nullable|array|max:'.ProductTags::LIMIT,
            'tags.*' => 'required|string|max:'.ProductTags::LENGTH,
        ]);
    }

    public static function barcodeRule(): Closure
    {
        return static function (string $attribute, string $value, Closure $fail): void {
            if (preg_match('/\AINT-[A-Z0-9]+(?:-[A-Z0-9]+)*\z/', $value)) {
                return;
            }
            if (preg_match('/\A(?:[0-9]{8}|[0-9]{12}|[0-9]{13})\z/', $value)) {
                $sum = 0;
                $digits = str_split(strrev($value));
                foreach ($digits as $index => $digit) {
                    $sum += (int) $digit * ($index % 2 ? 3 : 1);
                }
                if ($sum % 10 === 0) {
                    return;
                }
            }
            $fail(__('product-workflow.invalid_barcode'));
        };
    }

    public static function cents(string|int|float $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function money(?int $amount): ?string
    {
        return $amount === null ? null : sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    public static function normalize(array $input): array
    {
        foreach ($input as $field => &$value) {
            if ($value === null) {
                if ($field === 'price') {
                    $value = 0;
                }
                continue;
            }
            $value = match ($field) {
                'price', 'vendor_cost' => self::cents($value),
                'vendor_id', 'primary_category_id', 'subcategory_id', 'unit_id', 'brand_id',
                'stock_quantity', 'minimum_order', 'units_per_carton', 'vat_basis_points' => (int) $value,
                'available' => (bool) $value,
                'variant_stock' => array_map(fn ($quantity) => $quantity === null ? null : (int) $quantity, $value),
                'tags' => ProductTags::normalize($value),
                'gallery_ids' => array_map('intval', array_values($value)),
                'weight_kg', 'length_cm', 'width_cm', 'height_cm' => self::dimension((string) $value),
                default => $value,
            };
        }

        return $input;
    }

    private static function dimension(string $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole.'.'.str_pad($fraction, 3, '0');
    }

    public static function assertCategories(array $values): void
    {
        $parent = $values['primary_category_id'] ?? null;
        $child = $values['subcategory_id'] ?? null;
        if ($parent && ! CatalogCategory::whereKey($parent)->whereNull('parent_id')->exists()) {
            throw ValidationException::withMessages(['primary_category_id' => __('product-workflow.invalid_category')]);
        }
        if ($child && (! $parent || ! CatalogCategory::whereKey($child)->where('parent_id', $parent)->exists())) {
            throw ValidationException::withMessages(['subcategory_id' => __('product-workflow.invalid_subcategory')]);
        }
    }

    public static function assertComplete(Product $product, array $values): void
    {
        $rules = [
            'name_en' => 'required|string|max:200', 'name_ar' => 'required|string|max:200',
            'description_en' => 'required|string|max:2000', 'description_ar' => 'required|string|max:2000',
            'primary_category_id' => ['required', Rule::exists('catalog_categories', 'id')->where('active', true)->withoutTrashed()],
            'subcategory_id' => ['nullable', Rule::exists('catalog_categories', 'id')->where('active', true)->withoutTrashed()],
            'unit_id' => ['required', Rule::exists('catalog_units', 'id')->where('active', true)->withoutTrashed()],
            'brand_id' => ['nullable', Rule::exists('catalog_brands', 'id')->where('active', true)->withoutTrashed()],
            'minimum_order' => 'required|integer|min:1|max:1000000',
        ];
        if ($product->vendor_id && empty($values['variants'])) {
            $rules['vendor_sku'] = 'required|string|max:100';
            $rules['vendor_cost'] = 'required|integer|min:0';
        }
        Validator::make($values, $rules)->validate();
        self::assertCategories($values);
        ProductVariants::assertComplete($product, $values['variants'] ?? []);
    }
}
