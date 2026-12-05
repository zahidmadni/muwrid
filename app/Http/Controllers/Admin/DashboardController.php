<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\UploadStorage;
use App\Services\DashboardOperations;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->user()->cannot('admin.view')) {
            if ($request->user()->can('homepage.manage')) {
                return redirect()->route('admin.homepage.index', ['section' => 'business']);
            }

            foreach (['catalog.products.view' => 'admin.products.index', 'catalog.categories.view' => 'admin.categories.index', 'catalog.brands.view' => 'admin.brands.index', 'catalog.units.view' => 'admin.units.index', 'inquiries.manage' => 'admin.homepage.inquiries'] as $permission => $route) {
                if ($request->user()->can($permission)) {
                    return redirect()->route($route);
                }
            }

            if ($request->user()->can('view-platform-subscriptions')) {
                return to_route('admin.subscriptions.index');
            }

            abort(403);
        }

        if ($request->query('legacy') === '1') {
            return view('admin.dashboard-legacy', $this->legacyData());
        }

        $period = 'month';
        $date = CarbonImmutable::today();

        return view('admin.dashboard', [
            'initialData' => $this->makePayload($period, $date),
            'dataUrl' => route('admin.dashboard.data'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'period' => ['sometimes', 'in:year,month,week,day'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        return response()->json($this->makePayload(
            $filters['period'] ?? 'month',
            CarbonImmutable::parse($filters['date'] ?? now()->toDateString()),
        ));
    }

    private function legacyData(): array
    {
        return [
            'companyCount' => Company::count(), 'userCount' => User::count(), 'productCount' => Product::where('active', true)->count(),
            'orderCount' => Order::count(), 'pendingCount' => Order::where('status', 'pending')->count(),
            'orderValue' => Order::whereNotIn('status', ['rejected', 'cancelled'])->sum('total'),
            'recentOrders' => Order::with('company', 'user')->latest()->take(7)->get(),
            'activity' => AdminAction::with('actor', 'subject')->latest()->take(8)->get(),
        ];
    }

    private function makePayload(string $period, CarbonImmutable $date): array
    {
        $date = $date->startOfDay();
        [$start, $end, $slots] = $this->periodSlots($period, $date);
        $driver = DB::connection()->getDriverName();
        $bucket = match ($period) {
            'year' => $driver === 'sqlite' ? "CAST(strftime('%m', created_at) AS INTEGER)" : 'MONTH(created_at)',
            'month' => $driver === 'sqlite' ? "CAST(strftime('%d', created_at) AS INTEGER)" : 'DAYOFMONTH(created_at)',
            'week' => $driver === 'sqlite' ? 'DATE(created_at)' : 'DATE(created_at)',
            'day' => $driver === 'sqlite' ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)',
        };
        $aggregates = Order::query()->whereNotIn('status', ['rejected', 'cancelled'])
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("{$bucket} as bucket, SUM(total) as amount, SUM(subtotal) as net, SUM(tax) as tax, COUNT(*) as orders")
            ->groupBy('bucket')->get()->keyBy(fn ($row) => (string) $row->bucket);
        $subscriptionAggregates = Company::query()->whereNotNull('stripe_subscription_id')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("{$bucket} as bucket, COUNT(*) as subscriptions")
            ->groupBy('bucket')->get()->keyBy(fn ($row) => (string) $row->bucket);
        $chart = collect($slots)->values()->map(function (array $slot) use ($aggregates, $subscriptionAggregates) {
            $row = $aggregates->get((string) $slot['key']);
            $subscriptionRow = $subscriptionAggregates->get((string) $slot['key']);
            return [
                'label' => $slot['label'], 'title' => $slot['title'],
                'orders' => (int) ($row?->orders ?? 0),
                'subscriptions' => (int) ($subscriptionRow?->subscriptions ?? 0),
            ];
        })->all();
        $maxOrdersInBucket = (int) $aggregates->map(fn ($row) => (int) $row->orders)->max();
        $maxSubscriptionsInBucket = (int) $subscriptionAggregates->map(fn ($row) => (int) $row->subscriptions)->max();
        $ordersChartIsDemo = app()->environment('local') && $maxOrdersInBucket < 1000;
        $subscriptionChartIsDemo = app()->environment('local') && $maxSubscriptionsInBucket < 1000;
        if ($ordersChartIsDemo) {
            $orderSamples = [900, 2400, 4000, 3200, 0, 4600, 1800, 3500];
            foreach ($chart as $index => &$slot) $slot['orders'] = $orderSamples[$index % count($orderSamples)];
            unset($slot);
        }
        if ($subscriptionChartIsDemo) {
            $subscriptionSamples = [1500, 3300, 4000, 2200, 0, 4700, 2600, 3700];
            foreach ($chart as $index => &$slot) $slot['subscriptions'] = $subscriptionSamples[$index % count($subscriptionSamples)];
            unset($slot);
        }

        $bestSellingProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereBetween('orders.created_at', [$date->startOfMonth(), $date->endOfMonth()])
            ->whereNotIn('orders.status', ['rejected', 'cancelled'])
            ->selectRaw('products.id, products.name, products.sku, products.image_path, products.illustration, products.color, SUM(order_items.quantity) as units_sold, COUNT(DISTINCT orders.id) as order_count')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.image_path', 'products.illustration', 'products.color')
            ->orderByDesc('units_sold')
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
        $bestSellingProductsIsDemo = false;
        if (!$bestSellingProducts && app()->environment('local')) {
            $bestSellingProductsIsDemo = true;
            $bestSellingProducts = [
                ['id' => 'sample-toner', 'name' => 'Toner Aliya - 120 ml', 'sku' => 'M1-3-4-5-A', 'image' => null, 'illustration' => 'bottle', 'color' => '#fbf6e6', 'unitsSold' => 271, 'orderCount' => 247],
                ['id' => 'sample-serum', 'name' => 'Serum Aliya - 30 ml', 'sku' => 'M1-3-4-6-A', 'image' => null, 'illustration' => 'bottle', 'color' => '#f5f1e9', 'unitsSold' => 263, 'orderCount' => 240],
                ['id' => 'sample-coffee-cup', 'name' => 'Reem Roastery - A Cup of Coffee', 'sku' => 'M1-3-2-7-M', 'image' => null, 'illustration' => 'coffee', 'color' => '#f5eee6', 'unitsSold' => 128, 'orderCount' => 5],
                ['id' => 'sample-coffee-colombia', 'name' => 'Reem Roastery - Gustavo Colombian Coffee 250g', 'sku' => 'M1-3-2-6-M', 'image' => null, 'illustration' => 'coffee', 'color' => '#f5eee6', 'unitsSold' => 29, 'orderCount' => 6],
                ['id' => 'sample-coffee-guji', 'name' => 'Reem Roastery - Ethiopian Guji Coffee -250g', 'sku' => 'M1-3-2-4-M', 'image' => null, 'illustration' => 'coffee', 'color' => '#f5eee6', 'unitsSold' => 28, 'orderCount' => 5],
            ];
        }

        $recentOrders = Order::query()->with('company:id,name')->latest('created_at')->limit(5)->get()
            ->map(fn (Order $order) => [
                'id' => (int) $order->id,
                'number' => $order->number,
                'company' => $order->company?->name ?? __('Unknown company'),
                'status' => $order->status,
                'date' => $order->created_at?->translatedFormat('d M · H:i'),
                'total' => (int) $order->total,
            ])->all();
        $recentOrdersIsDemo = false;
        if (!$recentOrders && app()->environment('local')) {
            $recentOrdersIsDemo = true;
            $recentOrders = collect([
                ['number' => 'MW-2048', 'company' => 'Desert Crown Group', 'status' => 'processing', 'total' => 384500],
                ['number' => 'MW-2047', 'company' => 'Riyadh Business Center', 'status' => 'approved', 'total' => 216800],
                ['number' => 'MW-2046', 'company' => 'Najd Facilities Co.', 'status' => 'pending', 'total' => 148200],
                ['number' => 'MW-2045', 'company' => 'Al Waha Trading', 'status' => 'delivered', 'total' => 527600],
                ['number' => 'MW-2044', 'company' => 'Afaq Offices', 'status' => 'approved', 'total' => 96300],
            ])->values()->map(fn (array $order, int $index) => $order + [
                'id' => 'sample-order-'.$index,
                'date' => now()->subMinutes(($index + 1) * 37)->translatedFormat('d M · H:i'),
            ])->all();
        }

        [$monthStart, $monthEnd] = [$date->startOfMonth(), $date->endOfMonth()];
        $monthOrders = Order::query()->whereNotIn('status', ['rejected', 'cancelled'])
            ->whereBetween('created_at', [$monthStart, $monthEnd]);
        $monthGross = (int) (clone $monthOrders)->sum('total');
        $monthNet = (int) (clone $monthOrders)->sum('subtotal');
        $monthVat = (int) (clone $monthOrders)->sum('tax');
        $monthOrderCount = (int) (clone $monthOrders)->count();
        $now = now();
        $paid = Company::query()->where('is_suspended', false)->whereNotNull('stripe_subscription_id')
            ->where('subscription_status', 'active')
            ->where(fn ($query) => $query->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '>', $now))->count();
        $trials = Company::query()->where('is_suspended', false)->whereNull('stripe_subscription_id')->where('trial_ends_at', '>', $now)->count();
        $attention = Company::query()->where('is_suspended', false)->whereIn('subscription_status', ['past_due', 'unpaid'])->count();
        $newWorkspaces = Company::query()->whereDate('created_at', $date->toDateString())->count();
        return [
            'period' => $period, 'date' => $date->toDateString(),
            'today' => CarbonImmutable::today()->toDateString(),
            'operations' => (new DashboardOperations)->snapshot(),
            'operationsLabels' => __('dashboard-operations'),
            'ordersChartIsDemo' => $ordersChartIsDemo,
            'subscriptionChartIsDemo' => $subscriptionChartIsDemo,
            'chart' => $chart,
            'bestSellingProducts' => $bestSellingProducts,
            'bestSellingProductsIsDemo' => $bestSellingProductsIsDemo,
            'recentOrders' => $recentOrders,
            'recentOrdersIsDemo' => $recentOrdersIsDemo,
            'peak' => max(1, (int) collect($chart)->map(fn (array $slot) => max($slot['orders'], $slot['subscriptions']))->max()),
            'summary' => [
                'companyCount' => Company::count(), 'userCount' => User::count(),
                'productCount' => Product::where('active', true)->count(), 'orderCount' => Order::count(),
                'monthGross' => $monthGross, 'monthNet' => $monthNet,
                'monthVat' => $monthVat, 'monthOrderCount' => $monthOrderCount,
                'paid' => $paid, 'trials' => $trials, 'attention' => $attention,
                'newWorkspaces' => $newWorkspaces,
            ],
            'labels' => [
                'adminWorkspace' => __('ADMIN WORKSPACE'), 'heading' => __('Platform overview'),
                'subtitle' => __('Sales, workspaces and order momentum, drawn from your database.'),
                'bigPicture' => __('THE BIG PICTURE'), 'liveSnapshot' => __('LIVE SNAPSHOT'),
                'monthlySnapshot' => __('MONTHLY SNAPSHOT'), 'subscriptions' => __('Workspace subscriptions'),
                'live' => __('Live database data'), 'updated' => __('Updated'), 'refresh' => __('Refresh data'),
                'refreshing' => __('Refreshing…'), 'stale' => __('Could not refresh. Showing the last loaded data.'),
                'choosePeriod' => __('Choose chart period'), 'selectDate' => __('Choose a date'),
                'weekStartsSunday' => __('Weeks start on Sunday.'),
                'chartTitle' => __('Orders and subscriptions by period'),
                'chartDescription' => __('New orders and subscribed workspaces created in each period.'),
                'periods' => ['year' => __('Yearly'), 'month' => __('Monthly'), 'week' => __('Weekly'), 'day' => __('Daily')],
                'paid' => __('Active paid workspaces'), 'trials' => __('Current free trials'),
                'activeStatus' => __('Billing active'), 'trialStatus' => __('Trial in progress'),
                'attention' => __('Payment attention'), 'newWorkspaces' => __('New workspaces on selected date'),
                'financialTitle' => __('Order finance'), 'gross' => __('Gross order value'),
                'net' => __('Net order value'), 'vat' => __('VAT on orders'),
                'monthOrders' => __('orders this month'), 'taxRecorded' => __('Recorded on order requests'),
                'exVat' => __('Order value before VAT'), 'accountsNeedReview' => __('Accounts needing review'),
                'emptyOrders' => __('No orders in this period yet.'),
                'totalOrderValue' => __('Orders in selected period'), 'chartOrders' => __('Orders'),
                'chartOrdersSample' => __('Orders · sample'), 'chartSubscriptions' => __('Subscriptions'),
                'chartSubscriptionsSample' => __('Subscriptions · sample'),
                'sampleChartData' => __('Local preview values are shown when a series has no counts above 1K.'),
                'productPerformance' => __('PRODUCT PERFORMANCE'),
                'recentOrders' => __('Recent orders'), 'recentOrderActivityLabel' => __('ORDER ACTIVITY'),
                'recentOrderActivity' => __('The latest purchasing activity across your workspaces.'),
                'orderNumber' => __('Order'), 'company' => __('Company'), 'status' => __('Status'),
                'amount' => __('Amount'), 'sampleOrders' => __('Sample data'),
                'bestSellingProducts' => __('Best-selling products'),
                'rankedByUnitsSold' => __('Ranked by units sold in orders; rejected and cancelled requests are excluded.'),
                'unitsSold' => __('units'), 'productOrders' => __('orders'), 'sampleProducts' => __('Sample data'),
                'noBestSellingProducts' => __('Product sales will appear here once orders include products.'),
                'orderValue' => __('Order value'),
                'orderCount' => __('Order count'), 'total' => __('Total'), 'orders' => __('orders'),
                'noOrders' => __('No orders to show.'), 'notRevenue' => __('Order values are purchasing requests, not collected payments.'),
            ],
            'statuses' => collect([
                'pending' => __('Pending'), 'approved' => __('Approved'), 'processing' => __('Processing'),
                'shipped' => __('Shipped'), 'delivered' => __('Delivered'), 'rejected' => __('Rejected'),
                'cancelled' => __('Cancelled'), 'active' => __('Active'), 'trialing' => __('Trialing'),
                'past_due' => __('Past due'), 'unpaid' => __('Unpaid'), 'canceled' => __('Canceled'),
                'incomplete' => __('Incomplete'), 'paused' => __('Paused'),
            ])->all(),
        ];
    }

    private function periodSlots(string $period, CarbonImmutable $date): array
    {
        if ($period === 'year') {
            $start = $date->startOfYear();
            $slots = collect(range(0, 11))->map(fn (int $offset) => [
                'key' => $offset + 1,
                'label' => $start->addMonths($offset)->translatedFormat('M'),
                'title' => $start->addMonths($offset)->translatedFormat('F Y'),
            ]);
            return [$start, $date->endOfYear(), $slots->all()];
        }

        if ($period === 'month') {
            $start = $date->startOfMonth();
            $slots = collect(range(1, $date->daysInMonth))->map(fn (int $day) => [
                'key' => $day, 'label' => (string) $day,
                'title' => $start->addDays($day - 1)->translatedFormat('d M Y'),
            ]);
            return [$start, $date->endOfMonth(), $slots->all()];
        }

        if ($period === 'week') {
            $start = $date->startOfWeek(Carbon::SUNDAY);
            $slots = collect(range(0, 6))->map(fn (int $offset) => [
                'key' => $start->addDays($offset)->toDateString(),
                'label' => $start->addDays($offset)->translatedFormat('D'),
                'title' => $start->addDays($offset)->translatedFormat('d M Y'),
            ]);
            return [$start, $start->endOfWeek(Carbon::SATURDAY), $slots->all()];
        }

        $start = $date->startOfDay();
        $slots = collect(range(0, 23))->map(fn (int $hour) => [
            'key' => $hour, 'label' => sprintf('%02d', $hour),
            'title' => sprintf('%02d:00', $hour),
        ]);
        return [$start, $date->endOfDay(), $slots->all()];
    }
}
