<?php

namespace App\Services\ProductCatalogue;

use App\Models\ProductApprovalSetting;

final class ProductApprovalPolicy
{
    public const FIELDS = [
        'name_en', 'name_ar', 'description_en', 'description_ar', 'primary_category_id', 'subcategory_id',
        'brand_id', 'vendor_cost', 'weight_kg', 'length_cm', 'width_cm', 'height_cm', 'unit_id',
        'minimum_order', 'units_per_carton', 'gallery_ids',
    ];

    public const MODES = ['immediate', 'always', 'percent', 'absolute'];

    public static function requiresApproval(ProductApprovalSetting $settings, string $field, mixed $old, mixed $new): bool
    {
        if (in_array($field, ['stock_quantity', 'available', 'vendor_remarks', 'variant_stock'], true)) {
            return false;
        }

        if (! in_array($field, self::FIELDS, true)) {
            return true;
        }

        $rule = $settings->rules[$field] ?? [];
        $threshold = (int) ($rule['threshold'] ?? 0);

        return match ($rule['mode'] ?? 'always') {
            'immediate' => false,
            'absolute' => $old === null || $new === null || abs($new - $old) > $threshold,
            'percent' => $old === null || $new === null || (abs($new - $old) * 10000 > $old * $threshold),
            default => true,
        };
    }
}
