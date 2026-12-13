<?php

namespace App\Services;

use App\Services\ProductCatalogue\ProductMedia;
use App\Models\CatalogCategory;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Promotions\PromotionPricing;
use Illuminate\Database\Eloquent\Collection;
use App\Services\ProductCatalogue\CatalogueTotals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\Validation\ValidationException;

final class BuyerMarketplace
{
    private const CARD_RELATIONS = ['galleryImages', 'categories:id', 'brand:id,translations,active', 'catalogUnit:id,translations', 'vendor:id,name_en,name_ar'];

    public function __construct(private readonly BuyerOrderPricing $pricing, private readonly PromotionPricing $promotions) {}

    public function listing(Request $request): array
    {
        $validator = validator($request->query(), [
            'q' => 'nullable|string|max:150', 'category' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|min:1', 'brand' => 'nullable|integer|min:1', 'supplier' => 'nullable|integer|min:1',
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
            $term = $filters['q'];
            $query->where(fn (Builder $search) => $search
                ->matchingCatalogText($term)
                ->orWhereHas('brand', fn (Builder $brand) => $brand->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('primaryCategory', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('subcategory', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term))
                ->orWhereHas('categories', fn (Builder $category) => $category->where('active', true)->matchingCatalogText($term)));
        }
        if (isset($filters['category_id'])) {
            $category = CatalogCategory::where('active', true)->find($filters['category_id']);
            $ids = $category ? [$category->id, ...$category->children()->where('active', true)->pluck('id')->all()] : [];
            $query->where(fn (Builder $products) => $products
                ->whereIn('primary_category_id', $ids)->orWhereIn('subcategory_id', $ids)
                ->orWhereHas('categories', fn (Builder $related) => $related->whereIn('catalog_categories.id', $ids)));
        } elseif (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $query->when(isset($filters['brand']), fn (Builder $products) => $products->whereHas('brand', fn (Builder $brand) =>
            $brand->whereKey($filters['brand'])->where('active', true)
        ));
        $query->when(isset($filters['supplier']), fn (Builder $products) => $products->where('vendor_id', $filters['supplier']));
        match ($filters['source'] ?? null) {
            'mawrid' => $query->whereNull('vendor_id'),
            'supplier' => $query->whereNotNull('vendor_id'),
            default => null,
        };
        if (isset($filters['availability'])) {
            $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '>=', 'minimum_order');
        }
        foreach (['min' => '>=', 'max' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->where('price', $operator, (int) round((float) $filters[$key] * 100));
            }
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
            'price_low' => $query->orderBy('price')->orderBy('products.id'),
            'price_high' => $query->orderByDesc('price')->orderBy('products.id'),
            'newest' => $query->latest('products.created_at')->orderByDesc('products.id'),
            default => $collection === 'best'
                ? $query->orderByDesc('buyer_sales.sold')->orderByDesc('products.id')
                : $query->latest('products.created_at')->orderByDesc('products.id'),
        };

        $query->with(self::CARD_RELATIONS);
        $page = (int) ($filters['page'] ?? 1);
        $products = $query->paginate(20, ['products.*'], page: $page);
        $requiresStock = CatalogueTotals::requiresStock();
        $canBuy = $request->user()->can('place orders');
        $offers = $this->promotions->offers($request->user());

        return [
            'products' => $products->getCollection()->map(fn (Product $product) => $this->card($product, $requiresStock, $canBuy, $offers)),
            'pagination' => [
                'page' => $products->currentPage(), 'last' => $products->lastPage(),
                'total' => $products->total(), 'from' => $products->firstItem(), 'to' => $products->lastItem(),
            ],
            'filters' => array_replace([
                'q' => '', 'category' => '', 'category_id' => '', 'brand' => '', 'supplier' => '',
                'source' => '', 'availability' => '', 'min' => '', 'max' => '', 'collection' => '', 'sort' => 'recommended',
            ], array_diff_key($filters, ['page' => true])),
        ];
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
