<?php

namespace App\Services;

use App\Models\Order;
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
        $lines = DB::table('order_items as i')
            ->joinSub(Order::vendorListing($vendor), 'o', 'o.id', '=', 'i.order_id')
            ->whereIn('i.product_id', (clone $products)->select('id'))
            ->where('o.created_at', '>=', $start)
            ->where('o.created_at', '<', $today->addDay());
        $value = 'SUM(i.price * i.quantity - COALESCE(i.discount_total, 0))';
        $recent = (clone $lines)->select('o.id', 'o.number', 'o.created_at', 'o.status')
            ->selectRaw("$value as amount")
            ->groupBy('o.id', 'o.number', 'o.created_at', 'o.status')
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
