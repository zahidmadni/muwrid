<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $company = $request->user()->company;
        $orders = $company->orders();
        $total = (clone $orders)->whereNotIn('status', ['rejected', 'cancelled'])->sum('total');
        $monthly = collect(range(5, 0))->map(function ($i) use ($company) {
            $date = now()->startOfMonth()->subMonths($i);

            return ['month' => $date->translatedFormat('M'), 'total' => $company->orders()->whereNotIn('status', ['rejected', 'cancelled'])->whereBetween('created_at', [$date, $date->copy()->endOfMonth()])->sum('total')];
        });
        $categories = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->join('products', 'products.id', '=', 'order_items.product_id')->where('orders.company_id', $company->id)->whereNotIn('orders.status', ['rejected', 'cancelled'])->selectRaw('products.category, SUM(order_items.price * order_items.quantity - order_items.discount_total) as total')->groupBy('products.category')->orderByDesc('total')->get();

        return view('dashboard.index', ['total' => $total, 'orderCount' => (clone $orders)->count(), 'pendingCount' => (clone $orders)->where('status', 'pending')->count(), 'teamCount' => $company->users()->count(), 'recentOrders' => (clone $orders)->with('user')->latest()->take(5)->get(), 'monthly' => $monthly, 'categories' => $categories, 'products' => Product::visibleToCustomers()->take(3)->get()]);
    }
}
