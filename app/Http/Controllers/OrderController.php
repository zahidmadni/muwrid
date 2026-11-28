<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->company->orders()->with('user')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('q')) {
            $query->where('number', 'like', '%'.$request->string('q').'%');
        }

        return view('dashboard.orders', ['orders' => $query->paginate(12)->withQueryString()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['department' => 'required|string|max:100', 'delivery_address' => 'required|string|max:1000', 'notes' => 'nullable|string|max:2000']);
        $cart = $request->session()->get('cart', []);
        $products = Product::where('active', true)->whereIn('id', array_keys($cart))->get();
        if ($products->isEmpty()) {
            return back()->with('error', __('Add products to your cart first.'));
        }
        if ($products->count() !== count($cart)) {
            return back()->with('error', __('Some products are no longer available. Remove them before submitting.'));
        }
        $order = DB::transaction(function () use ($request, $data, $products, $cart) {
            $subtotal = $products->sum(fn ($p) => $p->price * $cart[$p->id]);
            $tax = (int) round($subtotal * .15);
            $order = $request->user()->company->orders()->create([...$data, 'user_id' => $request->user()->id, 'number' => 'LW-'.now()->format('ymd').'-'.strtoupper(Str::random(6)), 'subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax]);
            foreach ($products as $p) {
                $order->items()->create(['product_id' => $p->id, 'name' => $p->name, 'quantity' => $cart[$p->id], 'price' => $p->price]);
            }

            return $order;
        });
        $request->session()->forget('cart');

        return redirect()->route('orders.show', $order)->with('success', __('Order submitted for approval.'));
    }

    private function owned(Request $request, Order $order): void
    {
        abort_unless($order->company_id === $request->user()->company_id, 404);
    }

    public function show(Request $request, Order $order)
    {
        $this->owned($request, $order);

        return view('dashboard.order', ['order' => $order->load('items', 'user')]);
    }

    public function update(Request $request, Order $order)
    {
        $this->owned($request, $order);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        $changed = Order::where('id', $order->id)->where('status', 'pending')->update(['status' => $data['status']]);

        return back()->with($changed ? 'success' : 'error', $changed ? __('Order :status.', ['status' => __(ucfirst($data['status']))]) : __('This order has already been reviewed.'));
    }
}
