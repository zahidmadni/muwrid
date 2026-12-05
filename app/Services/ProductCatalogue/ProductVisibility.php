<?php

namespace App\Services\ProductCatalogue;

use App\Models\ProductApprovalSetting;
use Illuminate\Database\Eloquent\Builder;

final class ProductVisibility
{
    public static function apply(Builder $query): Builder
    {
        return $query->where('active', true)
            ->whereNull('variants')
            ->where('approval_status', 'approved')
            ->where('operational_status', 'active')
            ->where('available', true)
            ->where('price', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('vendor_id')->orWhereHas('vendor', fn ($vendor) =>
                $vendor->eligibleForCatalogue()
            ))
            ->where(fn (Builder $query) => $query->whereNull('primary_category_id')->orWhereHas('primaryCategory', fn ($category) => $category->where('active', true)))
            ->where(fn (Builder $query) => $query->whereNull('subcategory_id')->orWhereHas('subcategory', fn ($category) => $category->where('active', true)))
            ->when(ProductApprovalSetting::current()->require_stock, fn (Builder $query) =>
                $query->whereColumn('stock_quantity', '>=', 'minimum_order')
            );
    }
}
