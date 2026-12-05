<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Carbon\CarbonImmutable;

class DashboardOperations
{
    public function snapshot(): array
    {
        $now = CarbonImmutable::now();
        $monthStart = $now->startOfMonth();
        $products = Product::query();
        $buyers = User::query()->whereNotNull('company_id')
            ->whereDoesntHave('vendor')->whereDoesntHave('vendorMembership');
        $vendors = Vendor::query();
        $unfulfilled = Order::query()->whereIn('status', ['pending', 'approved', 'processing', 'shipped']);
        $received = Order::query()->whereBetween('created_at', [$monthStart, $now]);
        $deliveryEvents = AdminAction::query()
            ->where('subject_type', (new Order)->getMorphClass())
            ->where('action', 'order.status_updated')
            ->where('changes->after', 'delivered')
            ->selectRaw('subject_id, MIN(created_at) as delivered_at')
            ->groupBy('subject_id');
        $delivered = Order::query()->joinSub($deliveryEvents, 'delivery', 'delivery.subject_id', '=', 'orders.id')
            ->where('orders.status', 'delivered')
            ->whereBetween('delivery.delivered_at', [$monthStart, $now]);

        $dailyReceipts = (clone $received)->selectRaw('DATE(created_at) as day, SUM(total) as amount')
            ->groupByRaw('DATE(created_at)')->pluck('amount', 'day');
        $dailyDeliveries = (clone $delivered)->selectRaw('DATE(delivery.delivered_at) as day, SUM(orders.total) as amount')
            ->groupByRaw('DATE(delivery.delivered_at)')->pluck('amount', 'day');
        return [
            'month' => $monthStart->translatedFormat('F Y'),
            'metrics' => [
                'monthOrders' => $received->count(),
                'monthBackOrders' => null,
                'totalOrders' => Order::count(),
                'over24' => (clone $unfulfilled)->where('created_at', '<', $now->subHours(24))->count(),
                'over48' => (clone $unfulfilled)->where('created_at', '<', $now->subHours(48))->count(),
                'monthSales' => (int) $dailyDeliveries->sum(),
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
}
