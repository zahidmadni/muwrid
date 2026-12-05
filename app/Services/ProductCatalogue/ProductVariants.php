<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProductVariants
{
    public static function rules(bool $vendor): array
    {
        $money = ['nullable', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/'];
        $dimension = ['nullable', 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,3})?\z/'];

        return [
            'variants' => 'sometimes|array|list|max:100',
            'variants.*' => 'required|array:id,options,vendor_sku,barcode,vendor_cost,price,image_id,enabled,weight_kg,length_cm,width_cm,height_cm',
            'variants.*.id' => 'required|uuid|distinct:ignore_case',
            'variants.*.options' => 'required|array|list|min:1|max:3',
            'variants.*.options.*' => 'required|array:name,value',
            'variants.*.options.*.name' => 'required|string|max:60',
            'variants.*.options.*.value' => 'required|string|max:60',
            'variants.*.vendor_sku' => 'nullable|string|max:100',
            'variants.*.barcode' => ['bail', 'nullable', 'string', 'max:64', ProductInput::barcodeRule()],
            'variants.*.vendor_cost' => $money,
            'variants.*.price' => $vendor ? 'missing' : $money,
            'variants.*.image_id' => 'nullable|integer',
            'variants.*.enabled' => 'required|boolean',
            'variants.*.weight_kg' => $dimension,
            'variants.*.length_cm' => $dimension,
            'variants.*.width_cm' => $dimension,
            'variants.*.height_cm' => $dimension,
            'variant_stock' => 'sometimes|array|max:100',
            'variant_stock.*' => 'nullable|integer|min:0|max:4294967295',
        ];
    }

    public static function prepare(Product $product, array $input, bool $vendor): array
    {
        $existing = collect($product->variants ?? [])->keyBy('id');
        if (array_key_exists('variants', $input)) {
            if ($product->active && $input['variants'] !== []) {
                self::invalid('unpublish_for_variants');
            }
            $rows = [];
            foreach ($input['variants'] as $row) {
                $id = strtolower($row['id']);
                $old = $existing->get($id);
                $values = ProductInput::normalize(Arr::except($row, ['id', 'options', 'enabled', 'image_id']));
                $rows[$id] = [
                    'id' => $id, 'sku' => $old['sku'] ?? 'MWV-'.Str::ulid(),
                    'options' => $row['options'], 'enabled' => (bool) $row['enabled'],
                    'image_id' => isset($row['image_id']) ? (int) $row['image_id'] : null,
                    ...$values,
                ];
                if ($vendor) {
                    $rows[$id]['price'] = $old['price'] ?? null;
                }
            }
            if ($existing->keys()->diff(array_keys($rows))->isNotEmpty()) {
                self::invalid('disable_variant');
            }
            $input['variants'] = $rows === [] ? null : array_values($rows);
        }

        if (isset($input['variant_stock'])) {
            $allowed = array_column($input['variants'] ?? $product->variants ?? [], 'id');
            if (array_diff(array_keys($input['variant_stock']), $allowed)) {
                throw ValidationException::withMessages(['variant_stock' => __('product-editor.invalid_variant_stock')]);
            }
            $input['variant_stock'] = array_replace($product->variant_stock ?? [], $input['variant_stock']);
        }

        if ($input['variants'] ?? $product->variants) {
            unset($input['stock_quantity']);
        }

        return $input;
    }

    public static function authorizeReview(User $actor, array $current, array $proposed): void
    {
        $previous = array_column($current, null, 'id');
        foreach ($proposed as $row) {
            foreach (['price' => 'catalogue.selling-price', 'vendor_cost' => 'catalogue.vendor-cost'] as $field => $permission) {
                if (($previous[$row['id']][$field] ?? null) !== ($row[$field] ?? null)) {
                    abort_unless($actor->can($permission), 403);
                }
            }
        }
    }

    public static function assertValid(Product $product, array $values): void
    {
        $rows = $values['variants'] ?? [];
        if ($rows && $product->active) {
            self::invalid('unpublish_for_variants');
        }
        $combinations = [];
        $skus = [];
        $barcodes = [];
        foreach ($rows as $row) {
            $options = [];
            foreach ($row['options'] as $option) {
                $name = mb_strtolower(trim($option['name']));
                $value = mb_strtolower(trim($option['value']));
                if ($name === '' || $value === '' || isset($options[$name])) {
                    self::invalid('duplicate_options');
                }
                $options[$name] = $value;
            }
            ksort($options);
            $combination = json_encode($options, JSON_THROW_ON_ERROR);
            if (isset($combinations[$combination])) {
                self::invalid('duplicate_options');
            }
            $combinations[$combination] = true;
            self::addIdentifier($skus, $row['vendor_sku'] ?? null);
            self::addIdentifier($barcodes, $row['barcode'] ?? null);
            if ($row['image_id'] !== null && ! in_array($row['image_id'], $values['gallery_ids'] ?? [], true)) {
                self::invalid('variant_image_gallery');
            }
        }

        if (isset($values['barcode']) && isset($barcodes[mb_strtolower($values['barcode'])])
            || isset($values['vendor_sku']) && isset($skus[mb_strtolower($values['vendor_sku'])])) {
            self::invalid('duplicate_identifier');
        }

        $query = Product::whereKeyNot($product->id ?? 0);
        if ($barcodes && (clone $query)->whereIn('barcode', array_keys($barcodes))->exists()
            || $skus && $product->vendor_id && (clone $query)->where('vendor_id', $product->vendor_id)->whereIn('vendor_sku', array_keys($skus))->exists()) {
            self::invalid('duplicate_identifier');
        }

        if (! empty($values['barcode'])) {
            $barcodes[mb_strtolower($values['barcode'])] = true;
        }
        if (! empty($values['vendor_sku'])) {
            $skus[mb_strtolower($values['vendor_sku'])] = true;
        }
        if (! $barcodes && ! ($skus && $product->vendor_id)) {
            return;
        }
        foreach ($query->whereNotNull('variants')->select(['id', 'vendor_id', 'variants'])->lazyById() as $other) {
            foreach ($other->variants as $row) {
                if (isset($row['barcode']) && isset($barcodes[mb_strtolower($row['barcode'])])
                    || $product->vendor_id && $other->vendor_id === $product->vendor_id
                        && isset($row['vendor_sku']) && isset($skus[mb_strtolower($row['vendor_sku'])])) {
                    self::invalid('duplicate_identifier');
                }
            }
        }
    }

    public static function assertComplete(Product $product, array $rows): void
    {
        $enabled = array_filter($rows, fn ($row) => $row['enabled']);
        if ($rows && ! $enabled) {
            self::invalid('enabled_variant_required');
        }
        foreach ($enabled as $row) {
            if ($product->vendor_id && (blank($row['vendor_sku'] ?? null) || ! isset($row['vendor_cost']))) {
                self::invalid('variant_vendor_required');
            }
        }
    }

    public static function display(?array $rows, bool $cost): ?array
    {
        if ($rows === null) {
            return null;
        }

        return array_map(function ($row) use ($cost) {
            if (! $cost) {
                unset($row['vendor_cost']);
            }
            foreach (['price', 'vendor_cost'] as $field) {
                if (array_key_exists($field, $row)) {
                    $row[$field] = ProductInput::money($row[$field]);
                }
            }

            return $row;
        }, $rows);
    }

    private static function addIdentifier(array &$seen, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $key = mb_strtolower($value);
        if (isset($seen[$key])) {
            self::invalid('duplicate_identifier');
        }
        $seen[$key] = true;
    }

    private static function invalid(string $key): never
    {
        $message = $key === 'duplicate_identifier' ? __('product-workflow.'.$key) : __('product-editor.'.$key);
        throw ValidationException::withMessages(['variants' => $message]);
    }
}
