<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class VendorDashboard
{
    public function overview(Vendor $vendor, int $days): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $today = today()->toImmutable();
        $start = $today->subDays($days - 1);
        $products = Product::where('vendor_id', $vendor->id);
        $recent = DB::query()->fromSub(Order::vendorListing($vendor), 'o')
            ->joinSub(OrderItem::vendorTotals($vendor), 'i', 'i.order_id', '=', 'o.id')
            ->where('o.created_at', '>=', $start)
            ->where('o.created_at', '<', $today->addDay())
            ->select('o.id', 'o.number', 'o.created_at', 'o.status', 'i.vendor_amount as amount')
            ->latest('o.created_at')->orderByDesc('o.id')->limit(8)->get();

        $dashboard = app(DashboardOperations::class);
        $initialData = [
            'vendorDashboard' => true,
            'date' => $today->toDateString(),
            'labels' => DashboardOperations::productLabels(),
            'bestSellingProducts' => $dashboard->bestSellingProducts($today, $vendor),
            'operations' => $dashboard->fulfillment($vendor),
            'operationsLabels' => array_replace(__('dashboard-operations'), [
                'orderChartNote' => __('vendor-dashboard.chart_note'),
                'salesNote' => __('vendor-dashboard.sales_note'),
            ]),
        ];

        return compact('days', 'recent', 'initialData') + ['products' => $products->count()];
    }
}
