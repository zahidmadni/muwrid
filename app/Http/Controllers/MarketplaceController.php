<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\BuyerMarketplace;
use App\Services\ProductCatalogue\CatalogueTotals;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketplaceController extends Controller
{
    public function __construct(private readonly BuyerMarketplace $marketplace) {}

    public function index(Request $request)
    {
        if ($request->user()->hasRole('Buyer')) {
            try {
                $listing = $this->marketplace->listing($request);
            } catch (ValidationException $exception) {
                if ($request->expectsJson()) {
                    throw $exception;
                }

                return to_route('marketplace')->with('error', $exception->getMessage());
            }
            if ($request->expectsJson()) {
                return $this->privateJson($listing)->header('Vary', 'Accept');
            }
            return $this->buyerPage($request, [
                'initial' => $listing,
            ])->header('Vary', 'Accept');
        }

        $query = Product::visibleToCustomers();
        if ($request->filled('q')) {
            $query->matchingCatalogText($request->string('q')->limit(200)->toString());
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        return view('dashboard.marketplace', ['products' => $query->paginate(9)->withQueryString(), 'categories' => Product::visibleToCustomers()->distinct()->pluck('category')]);
    }

    public function show(Request $request, int $product)
    {
        abort_unless($request->user()->hasRole('Buyer'), 404);

        $page = $this->marketplace->details($product, $request->user()->can('place orders'), $request->user());
        $page['product']['wishlisted'] = DB::table('buyer_product_wishlist')->where($this->wishlistKey($request, $product))->exists();
        $page['product']['wishlistUrl'] = route('marketplace.wishlist', $product);

        return $this->buyerPage($request, $page);
    }

    public function saveWishlist(Request $request, int $product)
    {
        abort_unless($request->user()->hasRole('Buyer'), 404);
        Product::visibleToCustomers()->findOrFail($product);
        $request->validate(['saved' => 'required|boolean']);
        $saved = $request->boolean('saved');
        $key = $this->wishlistKey($request, $product);
        if ($saved) {
            DB::table('buyer_product_wishlist')->insertOrIgnore($key);
        } else {
            DB::table('buyer_product_wishlist')->where($key)->delete();
        }

        return $this->privateJson(['saved' => $saved]);
    }

    private function wishlistKey(Request $request, int $product): array
    {
        return [
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
            'product_id' => $product,
        ];
    }

    private function buyerPage(Request $request, array $page)
    {
        $canBuy = $request->user()->can('place orders');

        return response()->view('dashboard.buyer-marketplace', ['config' => $page + [
            'labels' => __('buyer-marketplace'),
            'art' => $this->marketplace->fallbackArt(),
            'cart' => $canBuy ? $this->marketplace->cart($request->session()->get('cart', []), $request->user()) : null,
            'canBuy' => $canBuy,
            'url' => route('marketplace'),
            'cartUrl' => $canBuy ? route('cart') : null,
            'cartRemoveUrl' => $canBuy ? route('cart.remove-items') : null,
            'csrf' => csrf_token(),
            'currency' => asset('images/saudi-riyal.svg'),
            'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function add(Request $request, Product $product)
    {
        $product = Product::visibleToCustomers()->findOrFail($product->id);
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:1000000']);
        $added = (int) $data['quantity'];
        if ($this->buyerJson($request) && $request->has('pack')) {
            $selection = $request->validate([
                'pack' => 'required|in:each,carton',
                'pack_size' => 'required|integer|min:1|max:1000000',
                'unit_price' => 'required|integer|min:1|max:4294967295',
                'vat_rate' => 'required|integer|between:0,10000',
            ]);
            $packSize = BuyerMarketplace::packSizes($product)[$selection['pack']] ?? null;
            if ($packSize !== (int) $selection['pack_size'] || $product->price !== (int) $selection['unit_price']
                || $product->vat_basis_points !== (int) $selection['vat_rate']) {
                throw ValidationException::withMessages(['quantity' => __('buyer-marketplace.product_changed')]);
            }
            $added *= $packSize;
        }
        $cart = $request->session()->get('cart', []);
        $requested = ($cart[$product->id] ?? 0) + $added;
        if ($this->buyerJson($request) && $requested > 1000000) {
            throw ValidationException::withMessages(['quantity' => __('product-workflow.quantity_unavailable')]);
        }
        $quantity = min(1000000, $requested);
        $this->validateQuantity($product, $quantity);
        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);

        if ($this->buyerJson($request)) {
            return $this->privateJson($this->marketplace->cart($cart, $request->user()));
        }

        return back()->with('success', __(':product added to your cart.', ['product' => $product->catalogText('name')]));
    }

    public function cart(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        if ($this->buyerJson($request)) {
            return $this->privateJson($this->marketplace->cart($cart, $request->user()))->header('Vary', 'Accept');
        }
        $products = Product::visibleToCustomers()->whereIn('id', array_keys($cart))->get();
        $quote = $this->marketplace->cart($cart, $request->user());
        $lines = collect($quote['lines'])->keyBy('id');
        $fingerprint = $quote['fingerprint'];

        return view('dashboard.cart', compact('products', 'cart', 'lines', 'fingerprint') + $quote['totals']);
    }

    public function update(Request $request, int $product)
    {
        if (! $this->buyerJson($request)) {
            Product::findOrFail($product);
        }
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:1000000']);
        $cart = $request->session()->get('cart', []);
        if ((int) $data['quantity'] === 0) {
            unset($cart[$product]);
        } else {
            $visibleProduct = Product::visibleToCustomers()->findOrFail($product);
            $this->validateQuantity($visibleProduct, (int) $data['quantity']);
            $cart[$product] = $data['quantity'];
        }
        $request->session()->put('cart', $cart);

        if ($this->buyerJson($request)) {
            return $this->privateJson($this->marketplace->cart($cart, $request->user()));
        }

        return back()->with('success', __('Cart updated.'));
    }

    public function removeCartItems(Request $request)
    {
        abort_unless($this->buyerJson($request), 404);
        $data = $request->validate([
            'clear' => 'sometimes|accepted|prohibits:ids',
            'ids' => 'required_without:clear|array|list|min:1',
            'ids.*' => 'required|integer|min:1|distinct',
        ]);

        $cart = isset($data['clear']) ? [] : array_diff_key(
            $request->session()->get('cart', []),
            array_fill_keys($data['ids'], true),
        );
        $request->session()->put('cart', $cart);

        return $this->privateJson($this->marketplace->cart($cart, $request->user()));
    }

    private function buyerJson(Request $request): bool
    {
        return $request->expectsJson() && $request->user()->hasRole('Buyer');
    }

    private function privateJson(array $data)
    {
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    private function validateQuantity(Product $product, int $quantity): void
    {
        if (! CatalogueTotals::quantityAvailable($product, $quantity, CatalogueTotals::requiresStock())) {
            throw ValidationException::withMessages(['quantity' => __('product-workflow.quantity_unavailable')]);
        }
    }
}
