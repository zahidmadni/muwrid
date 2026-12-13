<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Carbon\CarbonImmutable;

class DashboardOperations
{
    public function snapshot(): array
    {
        $now = CarbonImmutable::now();

        $products = Product::query();
        $buyers = User::query()->whereNotNull('company_id')
            ->whereDoesntHave('vendor')->whereDoesntHave('vendorMembership');
        $vendors = Vendor::query();
        $snapshot = $this->fulfillment();
        $snapshot['metrics'] += [
            'activeProducts' => (clone $products)->where('active', true)->count(),
            'zeroStock' => (clone $products)->where('stock_quantity', 0)->count(),
            'nearExpiry' => null,
            'expired' => null,
            'inventoryCost' => null,
            'unsold' => (clone $products)->whereDoesntHave('orders.order', fn ($query) => $query
                ->where('status', 'delivered')
                ->whereBetween('created_at', [$now->subMonthsNoOverflow(3), $now]))->count(),
            'activeCustomers' => (clone $buyers)->where('is_active', true)->count(),
            'inactiveCustomers' => (clone $buyers)->where('is_active', false)->count(),
            'activeVendors' => (clone $vendors)->where('status', 'active')->count(),
            'inactiveVendors' => (clone $vendors)->whereIn('status', ['inactive', 'suspended'])->count(),
        ];

        return $snapshot;
    }

    public function fulfillment(?Vendor $vendor = null): array
    {
        $now = CarbonImmutable::now();
        $monthStart = $now->startOfMonth();
        $orders = Order::query();
        $amount = 'orders.total';
        if ($vendor) {
            $orders->joinSub(OrderItem::vendorTotals($vendor), 'items', 'items.order_id', '=', 'orders.id');
            $amount = 'items.vendor_amount';
        }
        $unfulfilled = (clone $orders)->whereIn('status', ['pending', 'approved', 'processing', 'shipped']);
        $received = (clone $orders)->whereBetween('created_at', [$monthStart, $now]);
        $deliveryEvents = AdminAction::query()
            ->where('subject_type', (new Order)->getMorphClass())
            ->where('action', 'order.status_updated')
            ->where('changes->after', 'delivered')
            ->selectRaw('subject_id, MIN(created_at) as delivered_at')
            ->groupBy('subject_id');
        $delivered = (clone $orders)->joinSub($deliveryEvents, 'delivery', 'delivery.subject_id', '=', 'orders.id')
            ->where('orders.status', 'delivered')
            ->whereBetween('delivery.delivered_at', [$monthStart, $now]);

        $dailyReceipts = (clone $received)->selectRaw("DATE(created_at) as day, SUM($amount) as amount")
            ->groupByRaw('DATE(created_at)')->pluck('amount', 'day');
        $dailyDeliveries = (clone $delivered)->selectRaw("DATE(delivery.delivered_at) as day, SUM($amount) as amount")
            ->groupByRaw('DATE(delivery.delivered_at)')->pluck('amount', 'day');

        return [
            'month' => $monthStart->translatedFormat('F Y'),
            'metrics' => [
                'monthOrders' => $received->count(),
                'monthBackOrders' => null,
                'totalOrders' => $orders->count(),
                'over24' => (clone $unfulfilled)->where('created_at', '<', $now->subHours(24))->count(),
                'over48' => (clone $unfulfilled)->where('created_at', '<', $now->subHours(48))->count(),
                'monthSales' => (int) $dailyDeliveries->sum(),
            ],
            'days' => array_map(function (int $day) use ($monthStart, $dailyReceipts, $dailyDeliveries) {
                $date = $monthStart->addDays($day - 1);
                $key = $date->toDateString();

                return [
                    'day' => $day,
                    'label' => $date->translatedFormat('d M Y'),
                    'received' => (int) $dailyReceipts->get($key, 0),
                    'delivered' => (int) $dailyDeliveries->get($key, 0),
                ];
            }, range(1, $now->day)),
        ];
    }

    public static function productLabels(): array
    {
        return [
            'productPerformance' => __('PRODUCT PERFORMANCE'),
            'bestSellingProducts' => __('Best-selling products'),
            'rankedByUnitsSold' => __('Ranked by units sold in orders; rejected and cancelled requests are excluded.'),
            'unitsSold' => __('units'), 'productOrders' => __('orders'), 'sampleProducts' => __('Sample data'),
            'noBestSellingProducts' => __('Product sales will appear here once orders include products.'),
        ];
    }

    public function bestSellingProducts(CarbonImmutable $date, ?Vendor $vendor = null): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->when($vendor, fn ($query) => $query->where('products.vendor_id', $vendor->id))
            ->whereBetween('orders.created_at', [$date->startOfMonth(), $date->endOfMonth()])
            ->whereNotIn('orders.status', ['rejected', 'cancelled'])
            ->selectRaw('products.id, products.name, products.sku, products.image_path, products.illustration, products.color, SUM(order_items.quantity) as units_sold, COUNT(DISTINCT orders.id) as order_count')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.image_path', 'products.illustration', 'products.color')
            ->orderByDesc('units_sold')
            ->orderBy('products.id')
            ->limit(5)
            ->get()
            ->map(fn ($product) => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'image' => $product->image_path ? UploadStorage::url($product->image_path) : null,
                'illustration' => $product->illustration,
                'color' => $product->color,
                'unitsSold' => (int) $product->units_sold,
                'orderCount' => (int) $product->order_count,
            ])->all();
    }
}
