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

    public static function vendorTotals(Vendor $vendor): Builder
    {
        return static::forVendor($vendor)
            ->selectRaw('order_id, SUM((price * quantity - COALESCE(discount_total, 0)) * (quantity - warehouse_quantity) / quantity) as vendor_amount')
            ->groupBy('order_id');
    }

    public function lineTotal(): int
    {
        return $this->price * $this->quantity - ($this->discount_total ?? 0);
    }

    /** Line value of the units the vendor supplies (discount shared pro rata with the warehouse part). */
    public function vendorLineTotal(): int
    {
        return $this->price * $this->requestedQuantity() - intdiv((int) $this->discount_total * $this->vendorShare(), max(1, (int) $this->quantity));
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
