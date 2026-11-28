<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('active', true);
        if ($request->filled('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%')->orWhere('sku', 'like', '%'.$request->string('q').'%'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        return view('dashboard.marketplace', ['products' => $query->paginate(9)->withQueryString(), 'categories' => Product::where('active', true)->distinct()->pluck('category')]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->active, 404);
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:99']);
        $cart = $request->session()->get('cart', []);
        $cart[$product->id] = min(99, ($cart[$product->id] ?? 0) + $data['quantity']);
        $request->session()->put('cart', $cart);

        return back()->with('success', __(':product added to your cart.', ['product' => $product->name]));
    }

    public function cart(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::where('active', true)->whereIn('id', array_keys($cart))->get();
        $subtotal = $products->sum(fn ($p) => $p->price * $cart[$p->id]);

        return view('dashboard.cart', compact('products', 'cart', 'subtotal'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:99']);
        $cart = $request->session()->get('cart', []);
        if ($data['quantity'] === 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = $data['quantity'];
        }
        $request->session()->put('cart', $cart);

        return back()->with('success', __('Cart updated.'));
    }
}
