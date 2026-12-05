<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        abort_if(mb_strlen($query) > 100, 422);

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $query).'%';
        $user = $request->user();
        $results = [];

        if ($user->can('admin.orders')) {
            $orders = Order::query()->with('company:id,name')
                ->where(fn ($builder) => $builder->where('number', 'like', $term)
                    ->orWhereHas('company', fn ($company) => $company->where('name', 'like', $term)))
                ->latest('created_at')->limit(4)->get();
            foreach ($orders as $order) {
                $results[] = [
                    'type' => __('Order'), 'title' => $order->number,
                    'subtitle' => ($order->company?->name ?? __('Unknown company')).' · '.__($order->status),
                    'url' => route('admin.orders.show', $order),
                ];
            }
        }

        if ($user->can('catalog.products.view')) {
            $products = Product::query()->where(fn ($builder) => $builder->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)->orWhere('category', 'like', $term))
                ->orderBy('name')->limit(4)->get(['id', 'name', 'sku', 'category']);
            foreach ($products as $product) {
                $results[] = [
                    'type' => __('Product'), 'title' => $product->catalogText('name'),
                    'subtitle' => $product->sku.' · '.$product->category,
                    'url' => $user->can('catalog.products.edit') ? route('admin.products.edit', $product) : route('admin.products.index', ['q' => $product->sku]),
                ];
            }
        }

        if ($user->can('admin.users')) {
            $users = User::query()->where(fn ($builder) => $builder->where('name', 'like', $term)->orWhere('email', 'like', $term))
                ->orderBy('name')->limit(4)->get(['id', 'name', 'email']);
            foreach ($users as $account) {
                $results[] = [
                    'type' => __('User'), 'title' => $account->name,
                    'subtitle' => $account->email,
                    'url' => route('admin.users.edit', $account),
                ];
            }
        }

        if ($user->can('admin.subscriptions')) {
            $companies = Company::query()->where('name', 'like', $term)->orderBy('name')->limit(4)->get(['id', 'name', 'subscription_status']);
            foreach ($companies as $company) {
                $results[] = [
                    'type' => __('Workspace'), 'title' => $company->name,
                    'subtitle' => __($company->subscription_status ?: 'No active subscription'),
                    'url' => route('admin.subscriptions.edit', $company),
                ];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 12)]);
    }
}
