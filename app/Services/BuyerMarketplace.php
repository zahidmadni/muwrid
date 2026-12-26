<?php

namespace App\Services;

use App\Services\ProductCatalogue\ProductMedia;
use App\Services\ProductCatalogue\ProductTags;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Promotions\PromotionPricing;
use Illuminate\Database\Eloquent\Collection;
use App\Services\ProductCatalogue\CatalogueTotals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\Validation\ValidationException;

final class BuyerMarketplace
{
    private const CARD_RELATIONS = ['galleryImages', 'categories:id', 'brand:id,translations,active', 'catalogUnit:id,translations', 'vendor:id,name_en,name_ar'];

    public function __construct(private readonly BuyerOrderPricing $pricing, private readonly PromotionPricing $promotions,
        private readonly BuyerPrices $buyerPrices) {}

    public function listing(Request $request): array
    {
        $ids = ['nullable', 'string', 'max:500', 'regex:/^[1-9]\d{0,17}(,[1-9]\d{0,17})*$/D'];
        $validator = validator($request->query(), [
            'q' => 'nullable|string|max:150', 'category' => 'nullable|string|max:100',
            'category_id' => $ids, 'brand' => $ids,
            'source' => 'nullable|in:mawrid,supplier', 'availability' => 'nullable|in:stock',
            'min' => 'nullable|numeric|decimal:0,2|between:0,42949672.95',
            'max' => 'nullable|numeric|decimal:0,2|between:0,42949672.95',
            'collection' => 'nullable|in:new,best', 'sort' => 'nullable|in:recommended,name,price_low,price_high,newest',
            'page' => 'nullable|integer|between:1,100000',
        ]);
        if ($validator->fails()) {
            throw ValidationException::withMessages(['filters' => __('buyer-marketplace.invalid_filters')]);
        }
        $filters = array_filter($validator->validated(), static fn ($value) => $value !== null);
        if (isset($filters['min'], $filters['max']) && (float) $filters['min'] > (float) $filters['max']) {
            throw ValidationException::withMessages(['filters' => __('buyer-marketplace.invalid_price_range')]);
        }

        $query = Product::visibleToCustomers();
        if (isset($filters['q'])) {
            ProductTags::search($query, $filters['q'], fn (Builder $search, string $term) => $search
                ->matchingCatalogText($term)
                ->orWhereHas('brand', fn (Builder $brand) => $brand->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('primaryCategory', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('subcategory', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('categories', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term)));
        }
        if (isset($filters['category_id'])) {
            $selected = CatalogCategory::where('active', true)->whereKey(explode(',', $filters['category_id']))->pluck('id');
            $ids = $selected->merge(CatalogCategory::where('active', true)->whereIn('parent_id', $selected)->pluck('id'))->all();
            $query->where(fn (Builder $products) => $products
                ->whereIn('primary_category_id', $ids)->orWhereIn('subcategory_id', $ids)
                ->orWhereHas('categories', fn (Builder $related) => $related->whereIn('catalog_categories.id', $ids)));
        } elseif (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $query->when(isset($filters['brand']), fn (Builder $products) => $products->whereHas('brand', fn (Builder $brand) =>
            $brand->whereKey(explode(',', $filters['brand']))->where('active', true)
        ));
        match ($filters['source'] ?? null) {
            'mawrid' => $query->whereNull('vendor_id'),
            'supplier' => $query->whereNotNull('vendor_id'),
            default => null,
        };
        if (isset($filters['availability'])) {
            $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '>=', 'minimum_order');
        }
        $offers = $this->promotions->offers($request->user());
        $agreed = $this->buyerPrices->for($request->user());
        $price = 'products.price';
        if ($agreed !== []) {
            $query->leftJoinSub($this->buyerPrices->active($request->user()), 'buyer_prices', 'buyer_prices.agreed_product_id', '=', 'products.id');
            $price = DB::raw('COALESCE(buyer_prices.agreed_price, products.price)');
        }
        if (isset($filters['min']) || isset($filters['max'])) {
            $this->filterByPrice(
                $query, $offers, $price, $agreed,
                isset($filters['min']) ? (int) round((float) $filters['min'] * 100) : 0,
                isset($filters['max']) ? (int) round((float) $filters['max'] * 100) : PHP_INT_MAX,
            );
        }

        $collection = $filters['collection'] ?? '';
        if ($collection === 'new') {
            $query->where('products.created_at', '>=', now()->subDays(30));
        } elseif ($collection === 'best') {
            $sales = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.company_id', $request->user()->company_id)
                ->where('orders.status', 'delivered')
                ->selectRaw('order_items.product_id, SUM(order_items.quantity) AS sold')
                ->groupBy('order_items.product_id');
            $query->joinSub($sales, 'buyer_sales', 'buyer_sales.product_id', '=', 'products.id');
        }

        match ($filters['sort'] ?? 'recommended') {
            'name' => $query->orderByCatalogName(),
            'price_low' => $query->orderBy($price)->orderBy('products.id'),
            'price_high' => $query->orderByDesc($price)->orderBy('products.id'),
            'newest' => $query->latest('products.created_at')->orderByDesc('products.id'),
            default => $collection === 'best'
                ? $query->orderByDesc('buyer_sales.sold')->orderByDesc('products.id')
                : $query->latest('products.created_at')->orderByDesc('products.id'),
        };

        $query->with(self::CARD_RELATIONS);
        $page = (int) ($filters['page'] ?? 1);
        $products = $query->paginate(20, ['products.*'], page: $page);
        $this->buyerPrices->apply($products->getCollection(), $request->user());
        $requiresStock = CatalogueTotals::requiresStock();
        $canBuy = $request->user()->can('place orders');

        return [
            'products' => $products->getCollection()->map(fn (Product $product) => $this->card($product, $requiresStock, $canBuy, $offers)),
            'pagination' => [
                'page' => $products->currentPage(), 'last' => $products->lastPage(),
                'total' => $products->total(), 'from' => $products->firstItem(), 'to' => $products->lastItem(),
            ],
            'filters' => array_replace([
                'q' => '', 'category' => '', 'category_id' => '', 'brand' => '',
                'source' => '', 'availability' => '', 'min' => '', 'max' => '', 'collection' => '', 'sort' => 'recommended',
            ], array_diff_key($filters, ['page' => true])),
        ];
    }

    /** Choices for the filter panel: only values that visible products use. */
    public function filterOptions(): array
    {
        $visible = fn () => Product::visibleToCustomers();
        $used = $visible()->distinct()->pluck('primary_category_id')
            ->merge($visible()->distinct()->pluck('subcategory_id'))
            ->merge(DB::table('catalog_category_product')->whereIn('product_id', $visible()->select('products.id'))->distinct()->pluck('category_id'))
            ->filter()->unique();
        $categories = CatalogCategory::where('active', true)
            ->where(fn (Builder $query) => $query->whereKey($used)
                ->orWhereHas('children', fn (Builder $child) => $child->whereKey($used)->where('active', true)))
            ->orderBy('sort_order')->orderByCatalogName()->get();
        $children = $categories->groupBy(fn (CatalogCategory $category) => $categories->contains('id', $category->parent_id) ? $category->parent_id : 0);
        $option = fn ($item, ?int $parent = null) => ['id' => (string) $item->id, 'label' => $item->catalogText('name'), 'parent' => $parent ? (string) $parent : null];

        return [
            'categories' => $children->get(0, collect())->flatMap(fn (CatalogCategory $category) => [
                $option($category),
                ...$children->get($category->id, collect())->map(fn (CatalogCategory $child) => $option($child, $category->id)),
            ])->values(),
            'brands' => CatalogBrand::where('active', true)->whereIn('id', $visible()->select('brand_id'))
                ->orderByCatalogName()->get()->map(fn (CatalogBrand $brand) => $option($brand)),
            // When stock is required, every product shown is already in stock.
            'stock' => ! CatalogueTotals::requiresStock(),
        ];
    }

    /** Compares the price on the product card, so promotions and Muwrid prices this buyer gets are included. */
    private function filterByPrice(Builder $query, Collection $offers, string|Expression $price, array $agreed, int $min, int $max): void
    {
        $promoted = $matching = [];
        if ($offers->isNotEmpty()) {
            // A promotion never raises a price, so products already below the minimum can't match.
            $candidates = (clone $query)->where('price', '>=', $min)->with('categories:id')
                ->select(['id', 'price', 'minimum_order', 'brand_id', 'primary_category_id', 'subcategory_id']);
            foreach ($candidates->lazyById() as $product) {
                // Promotions don't apply to a Muwrid price.
                if (isset($agreed[$product->id])) {
                    continue;
                }
                $quantity = max(1, $product->minimum_order);
                $promotion = $this->promotions->preview($product, $offers, $quantity);
                if ($promotion['discount'] === 0) {
                    continue;
                }
                $promoted[] = $product->id;
                $unit = BuyerOrderPricing::unitPrice($product, $promotion, $quantity);
                if ($unit >= $min && $unit <= $max) {
                    $matching[] = $product->id;
                }
            }
        }

        $query->where(fn (Builder $products) => $products
            ->where(fn (Builder $regular) => $regular->whereBetween($price, [$min, $max])->whereIntegerNotInRaw('products.id', $promoted))
            ->orWhereIntegerInRaw('products.id', $matching));
    }

    public function cart(array $cart, ?User $buyer = null): array
    {
        $cart = array_filter($cart, static fn ($quantity, $id) => (int) $id > 0 && (int) $quantity > 0, ARRAY_FILTER_USE_BOTH);
        $quote = $this->pricing->quote(array_map(fn ($id, $quantity) => [
            'id' => (int) $id, 'quantity' => (int) $quantity,
        ], array_keys($cart), array_values($cart)), buyer: $buyer);
        foreach ($quote['lines'] as &$line) {
            $line['update'] = route('cart.update', $line['id']);
        }
        unset($line);

        return [
            'lines' => $quote['lines'], 'totals' => $quote['totals'], 'errors' => $quote['errors'],
            'count' => array_sum($cart), 'fingerprint' => $quote['fingerprint'],
        ];
    }

    /** Settings shared by the buyer pages that show products and the cart. */
    public function pageConfig(Request $request): array
    {
        $canBuy = $request->user()->can('place orders');

        return [
            'labels' => __('buyer-marketplace'),
            'art' => $this->fallbackArt(),
            'cart' => $canBuy ? $this->cart($request->session()->get('cart', []), $request->user()) : null,
            'canBuy' => $canBuy,
            'url' => route('marketplace'),
            'cartUrl' => $canBuy ? route('cart') : null,
            'cartRemoveUrl' => $canBuy ? route('cart.remove-items') : null,
            'csrf' => csrf_token(),
            'currency' => asset('images/saudi-riyal.svg'),
            'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
        ];
    }

    /** Marketplace cards for the given products, keyed by id. Products buyers can't see are left out. */
    public function cards(array $ids, User $buyer): \Illuminate\Support\Collection
    {
        $offers = $this->promotions->offers($buyer);
        $requiresStock = CatalogueTotals::requiresStock();
        $canBuy = $buyer->can('place orders');

        $products = Product::visibleToCustomers()->whereKey($ids)
            ->with([...self::CARD_RELATIONS, 'primaryCategory:id,translations', 'subcategory:id,translations'])->get();
        $this->buyerPrices->apply($products, $buyer);

        return $products->mapWithKeys(fn (Product $product) => [$product->id => [
            ...$this->card($product, $requiresStock, $canBuy, $offers),
            'category' => $product->primaryCategory?->catalogText('name') ?: $product->category,
            'subcategory' => $product->subcategory?->catalogText('name'),
            'barcode' => $product->barcode,
        ]]);
    }

    public function fallbackArt(): array
    {
        $types = ['paper', 'coffee', 'cleaner', 'pens', 'keyboard', 'water', 'tissue', 'notebook'];

        return array_combine($types, array_map(fn (string $type) => view('components.product-art', [
            'type' => $type, 'attributes' => new ComponentAttributeBag,
        ])->render(), $types));
    }

    public function details(int $id, bool $canBuy, ?User $buyer = null, bool $includeUnpublished = false): array
    {
        $product = ($includeUnpublished ? Product::query() : Product::visibleToCustomers())
            ->with([...self::CARD_RELATIONS, 'primaryCategory:id,translations', 'subcategory:id,translations'])
            ->findOrFail($id);
        $this->buyerPrices->apply([$product], $buyer);
        $requiresStock = CatalogueTotals::requiresStock();
        $offers = $this->promotions->offers($buyer);
        $card = $this->card($product, $requiresStock, $canBuy, $offers);
        $bottlesPerBox = preg_match('/^Box of ([1-9][0-9]{0,5}) bottles(?:$| · )/i', $card['unit'] ?? '', $packaging)
            ? (int) $packaging[1] : null;
        $galleryUrls = $product->galleryUrls();
        $gallery = collect($product->gallery_ids ?? [])->map(fn ($image) => $galleryUrls[$image] ?? route('catalogue.image', [
            'product' => $product->id, 'image' => $image,
        ]));
        $thumbnails = [];
        foreach ($product->galleryImages as $image) {
            if (isset($galleryUrls[$image->id]) && ($thumbnail = ProductMedia::thumbnailUrl($image->path))) {
                $thumbnails[$galleryUrls[$image->id]] = $thumbnail;
            }
        }
        if ($product->image_path) {
            $main = UploadStorage::url($product->image_path);
            $gallery->push($main);
            if ($thumbnail = ProductMedia::thumbnailUrl($product->image_path)) {
                $thumbnails[$main] = $thumbnail;
            }
        }

        $others = Product::visibleToCustomers()->whereKeyNot($product->id)->with(self::CARD_RELATIONS)->orderByDesc('id');
        $sameCategory = clone $others;
        if ($product->primary_category_id) {
            $sameCategory->where('primary_category_id', $product->primary_category_id);
        } else {
            $sameCategory->where('category', $product->category);
        }
        $related = $sameCategory->limit(4)->get();
        $relatedLabel = __('buyer-marketplace.related_products');
        if ($related->isEmpty()) {
            $related = $others->limit(4)->get();
            $relatedLabel = __('buyer-marketplace.more_products');
        }
        $this->buyerPrices->apply($related, $buyer);

        return [
            'product' => array_replace($card, [
                'description' => $product->catalogText('description') ?? '',
                'gallery' => $gallery->unique()->values(),
                'galleryThumbnails' => (object) $thumbnails,
                'category' => $product->primaryCategory?->catalogText('name') ?: $product->category,
                'subcategory' => $product->subcategory?->catalogText('name'),
                'packs' => self::packSizes($product),
                'bottlesPerBox' => $bottlesPerBox,
                'barcode' => $product->barcode,
                'weight' => $product->weight_kg,
                'dimensions' => [
                    'length' => $product->length_cm, 'width' => $product->width_cm, 'height' => $product->height_cm,
                ],
                'quoteUrl' => route('home.quote-draft'),
                'promotionQuoteUrl' => $canBuy && $offers->isNotEmpty() ? route('buyer.orders.quote') : null,
            ]),
            'related' => $related->map(fn (Product $relatedProduct) => $this->card($relatedProduct, $requiresStock, $canBuy, $offers)),
            'relatedLabel' => $relatedLabel,
        ];
    }

    public static function packSizes(Product $product): array
    {
        $packs = ['each' => 1];
        if ($product->units_per_carton > 1 && $product->units_per_carton <= BuyerOrderPricing::MAX_QUANTITY) {
            $packs['carton'] = $product->units_per_carton;
        }

        return $packs;
    }

    private function card(Product $product, bool $requiresStock, bool $canBuy, Collection $offers): array
    {
        $quantity = max(1, $product->minimum_order);
        $price = $offers->isEmpty() ? null : $this->promotions->preview($product, $offers, $quantity);

        $card = $this->pricing->product($product, $requiresStock, $price, $quantity);

        return [
            ...$card,
            'promotionHint' => $card['promotion'] ? null : $this->promotions->conditionalOffer($product, $offers, $quantity, $card['maximum']),
            'brand' => $product->brand?->active ? $product->brand->catalogText('name') : null,
            'supplier' => $product->vendor?->{'name_'.app()->getLocale()},
            'description' => Str::limit($product->catalogText('description') ?? '', 1600),
            'vat' => (int) $product->vat_basis_points,
            'inStock' => $product->stock_quantity > 0 && $product->stock_quantity >= $product->minimum_order,
            'pack' => $product->units_per_carton,
            'illustration' => $product->illustration,
            'add' => $canBuy ? route('cart.add', $product) : null,
            'url' => route('marketplace.show', $product),
        ];
    }
}
