<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The products one buyer keeps in My List, separately for each company. */
final class BuyerList
{
    public const LIMIT = 500;

    public function __construct(private readonly BuyerMarketplace $marketplace, private readonly BuyerPrices $prices) {}

    public function config(User $buyer): array
    {
        return [
            'ids' => $this->items($buyer)->pluck('product_id')->map(fn ($id) => (int) $id),
            'labels' => __('my-list'),
            'url' => route('my-list'),
        ];
    }

    public function rows(User $buyer): array
    {
        $items = $this->items($buyer)->orderByDesc('created_at')->orderByDesc('product_id')->pluck('created_at', 'product_id');
        $cards = $this->marketplace->cards($items->keys()->all(), $buyer);

        return $items->filter(fn ($added, $id) => $cards->has($id))->map(fn ($added, $id) => [
            ...array_diff_key($cards[$id], array_flip(['supplier', 'description'])),
            'addedAt' => Carbon::parse($added)->toIso8601String(),
        ])->values()->all();
    }

    /** The latest products and the total, as staff see them on the customer page. */
    public function preview(User $buyer, int $limit = 5): array
    {
        $listed = Product::visibleToCustomers()->joinSub(
            $this->items($buyer)->select(['product_id as listed_id', 'created_at as listed_at']), 'my_list', 'my_list.listed_id', '=', 'products.id',
        );
        $total = $listed->count();
        $products = $total ? $listed->with('galleryImages')->orderByDesc('listed_at')->orderByDesc('listed_id')->limit($limit)->get(['products.*']) : collect();
        $this->prices->apply($products, $buyer);

        return compact('products', 'total');
    }

    /** My List for staff: normal, vendor and Muwrid prices. Products removed from the list stay while they have a Muwrid price. */
    public function priceRows(User $buyer, bool $showCost): array
    {
        $added = $this->items($buyer)->pluck('created_at', 'product_id');
        $agreed = $this->prices->all($buyer);

        return Product::visibleToCustomers()->whereKey($added->keys()->merge(array_keys($agreed))->unique()->all())
            ->with(['galleryImages', 'vendor:id,name_en,name_ar', 'brand:id,translations', 'primaryCategory:id,translations', 'subcategory:id,translations'])
            ->get()->map(fn (Product $product) => [
                'id' => $product->id, 'name' => $product->catalogText('name'), 'sku' => $product->sku, 'barcode' => $product->barcode,
                'image' => $product->catalogueThumbnailUrl(),
                'category' => $product->primaryCategory?->catalogText('name') ?: $product->category,
                'subcategory' => $product->subcategory?->catalogText('name'),
                'brand' => $product->brand?->catalogText('name'), 'vendor' => $product->vendor?->{'name_'.app()->getLocale()},
                'price' => $product->price, 'agreed' => $agreed[$product->id] ?? null,
                'unused' => isset($agreed[$product->id]) && $agreed[$product->id] < (int) $product->vendor_cost,
                'stock' => $product->stock_quantity,
                'addedAt' => isset($added[$product->id]) ? Carbon::parse($added[$product->id])->toIso8601String() : null,
            ] + ($showCost ? ['cost' => $product->vendor_cost] : []))->all();
    }

    /** Whether staff may price the product for this buyer. */
    public function priceable(User $buyer, int $product): bool
    {
        return isset($this->prices->all($buyer)[$product])
            || ($this->items($buyer)->where('product_id', $product)->exists() && Product::visibleToCustomers()->whereKey($product)->exists());
    }

    /** The given products that staff may price for this buyer. */
    public function priceableIds(User $buyer, array $products): array
    {
        $known = $this->items($buyer)->pluck('product_id')->merge(array_keys($this->prices->all($buyer)))->unique();

        return Product::visibleToCustomers()->whereKey($known->intersect($products)->values()->all())->pluck('id')->all();
    }

    public function add(User $buyer, int $product): void
    {
        Product::visibleToCustomers()->findOrFail($product);
        if ($this->items($buyer)->where('product_id', '!=', $product)->count() >= self::LIMIT) {
            throw ValidationException::withMessages(['product' => __('my-list.limit', ['count' => self::LIMIT])]);
        }
        DB::table('buyer_list_items')->insertOrIgnore([
            'company_id' => $buyer->company_id, 'user_id' => $buyer->id, 'product_id' => $product, 'created_at' => now(),
        ]);
    }

    public function remove(User $buyer, array $products): void
    {
        $this->items($buyer)->whereIn('product_id', $products)->delete();
    }

    private function items(User $buyer): Builder
    {
        return DB::table('buyer_list_items')->where(['company_id' => $buyer->company_id, 'user_id' => $buyer->id]);
    }
}
