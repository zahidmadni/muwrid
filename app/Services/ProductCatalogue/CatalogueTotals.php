<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use App\Models\ProductApprovalSetting;

final class CatalogueTotals
{
    public static function quantityAvailable(Product $product, int $quantity, bool $requireStock): bool
    {
        return $quantity >= $product->minimum_order
            && (! $requireStock || ($product->stock_quantity !== null && $product->stock_quantity >= $quantity));
    }

    public static function calculate(iterable $products, array $quantities, array $prices = []): array
    {
        $netByRate = [];
        foreach ($products as $product) {
            $rate = $product->vat_basis_points;
            $netByRate[$rate] = ($netByRate[$rate] ?? 0) + ($prices[$product->id]['net'] ?? $product->price * $quantities[$product->id]);
        }
        $subtotal = array_sum($netByRate);
        $tax = 0;
        foreach ($netByRate as $rate => $net) {
            // Split the quotient before multiplication so integer arithmetic stays bounded.
            $tax += intdiv($net, 10000) * $rate + intdiv(($net % 10000) * $rate + 5000, 10000);
        }

        return ['subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax];
    }

    public static function requiresStock(): bool
    {
        return ProductApprovalSetting::current()->require_stock;
    }
}
