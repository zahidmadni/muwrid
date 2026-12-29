<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['discount_total' => 'integer', 'promotion_snapshot' => 'array'];
    }

    public function scopeForVendor(Builder $query, Vendor $vendor): void
    {
        // A line belongs to the vendor it was reassigned to, otherwise to its product's vendor.
        // Lines served entirely from warehouse stock are not the vendor's to supply.
        $query->where(fn (Builder $lines) => $lines->where('order_items.vendor_id', $vendor->id)
            ->orWhere(fn (Builder $own) => $own->whereNull('order_items.vendor_id')
                ->whereIn('order_items.product_id', Product::where('vendor_id', $vendor->id)->select('id'))))
            ->whereColumn('order_items.quantity', '>', 'order_items.warehouse_quantity');
    }

    /** Units the vendor was asked for before any change proposal: the order quantity minus what the warehouse covers. */
    public function vendorShare(): int
    {
        return max(0, (int) $this->quantity - (int) $this->warehouse_quantity);
    }

    /** Quantity the vendor is asked to supply, after any approved change. */
    public function requestedQuantity(): int
    {
        return $this->procurement_quantity ?? $this->vendorShare();
    }

    /** Each order's value to the vendor at its cost price. Null when any of its lines has no cost yet. */
    public static function vendorTotals(Vendor $vendor): Builder
    {
        return static::forVendor($vendor)
            ->selectRaw('order_id, CASE WHEN COUNT(*) = COUNT(vendor_cost)
                THEN SUM(vendor_cost * COALESCE(procurement_quantity, quantity - warehouse_quantity)) END as vendor_amount')
            ->groupBy('order_id');
    }

    public function lineTotal(): int
    {
        return $this->price * $this->quantity - ($this->discount_total ?? 0);
    }

    /** Units the vendor supplies at its cost price, or null when the line has no cost yet. Never the selling price. */
    public function vendorCostTotal(): ?int
    {
        return $this->vendor_cost === null ? null : (int) $this->vendor_cost * $this->requestedQuantity();
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
