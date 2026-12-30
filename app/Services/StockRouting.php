<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;

/**
 * Serves each order line from MUWRID warehouse stock first and sends only the shortfall to the vendor.
 * Reservations stay 'reserved' until warehouse picking consumes them (not built yet) or the order is cancelled.
 */
class StockRouting
{
    public function enabled(): bool
    {
        return (bool) (DB::table('procurement_settings')->where('id', 1)->value('warehouse_first') ?? true);
    }

    /** Units of a product not yet promised to another open order. */
    public function available(Product $product): int
    {
        $held = (int) StockReservation::where('product_id', $product->id)->where('status', 'reserved')->sum('quantity');

        return max(0, (int) $product->warehouse_quantity - $held);
    }

    /** @param  list<int>|null  $itemIds  only these lines, or every line of a new order */
    public function route(Order $order, ?array $itemIds = null): void
    {
        if (! $this->enabled()) {
            return;
        }
        DB::transaction(function () use ($order, $itemIds) {
            $items = $order->items()->whereNotNull('product_id')->when($itemIds !== null, fn ($lines) => $lines->whereKey($itemIds))->orderBy('product_id')->get();
            $products = Product::whereKey($items->pluck('product_id')->unique()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $left = $products->map(fn (Product $product) => $this->available($product));
            foreach ($items as $item) {
                $take = min($item->quantity, $left[$item->product_id] ?? 0);
                if ($take <= 0) {
                    continue;
                }
                $left[$item->product_id] -= $take;
                StockReservation::create(['order_item_id' => $item->id, 'product_id' => $item->product_id, 'quantity' => $take]);
                $item->update(['warehouse_quantity' => $take, 'procurement_quantity' => $item->quantity - $take]);
            }
        });
    }

    public function release(Order $order): void
    {
        StockReservation::where('status', 'reserved')->whereIn('order_item_id', $order->items()->select('id'))->update(['status' => 'released']);
    }
}
