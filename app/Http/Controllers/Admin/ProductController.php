<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CatalogueController;
use App\Http\Requests\Admin\SaveCatalogProduct;
use App\Http\Resources\Admin\CatalogProductResource;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductApprovalSetting;
use App\Services\ProductCatalogue\ProductAudit;
use App\Services\ProductCatalogue\ProductInput;
use App\Services\ProductCatalogue\ProductMedia;
use App\Services\CatalogRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public const ILLUSTRATIONS = ['paper', 'coffee', 'cleaner', 'pens', 'keyboard', 'water', 'tissue', 'notebook', 'laptop'];

    public function inventory()
    {
        $products = Product::query()->withSum(['reservations as reserved_quantity' => fn ($reserved) => $reserved->where('status', 'reserved')], 'quantity')
            ->orderBy('name')->orderBy('id')->paginate(20);

        return view('admin.inventory.index', ['section' => 'inventory_list', 'products' => $products]);
    }

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return app(CatalogueController::class)->index($request);
        }

        $filters = $request->validate([
            'q' => 'nullable|string|max:200', 'active' => 'nullable|boolean',
            'sort' => ['nullable', Rule::in(['newest', 'name', 'price_low', 'price_high'])],
            'related' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1', 'brand_id' => 'nullable|integer|min:1', 'category_id' => 'nullable|integer|min:1', 'unit_id' => 'nullable|integer|min:1',
        ]);
        $related = $request->boolean('related') && (isset($filters['brand_id']) || isset($filters['category_id']) || isset($filters['unit_id']));
        $query = Product::with(['brand', 'categories', 'catalogUnit']);
        $query->when(isset($filters['q']), fn ($query) => $query->matchingCatalogText($filters['q']))
            ->when($filters['brand_id'] ?? null, fn ($query, $brand) => $query->where('brand_id', $brand))
            ->when($filters['unit_id'] ?? null, fn ($query, $unit) => $query->where('unit_id', $unit))
            ->when($filters['category_id'] ?? null, fn ($query, $category) => $query->whereHas('categories', fn ($categories) => $categories->whereKey($category)));
        if (isset($filters['active'])) {
            $query->where('active', $filters['active']);
        }

        match ($filters['sort'] ?? 'newest') {
            'name' => $query->orderByCatalogName(),
            'price_low' => $query->orderBy('price')->orderBy('id'),
            'price_high' => $query->orderByDesc('price')->orderBy('id'),
            default => $query->orderByDesc('id'),
        };

        return CatalogProductResource::collection($query->paginate($related ? 8 : 15)->withQueryString());
    }

    public function create()
    {
        return to_route('admin.catalogue.create');
    }

    public function edit(Product $product)
    {
        return to_route('admin.catalogue.edit', $product);
    }

    public function show(Request $request, Product $product)
    {
        $product->load(['brand', 'categories', 'catalogUnit']);

        return $request->expectsJson()
            ? new CatalogProductResource($product)
            : view('admin.catalog.product-details', compact('product'));
    }

    public function detailsPage(Request $request, Product $product)
    {
        $page = app(\App\Services\BuyerMarketplace::class)->details($product->id, false, $request->user(), true);
        $page['labels'] = __('buyer-marketplace');
        $page['art'] = app(\App\Services\BuyerMarketplace::class)->fallbackArt();
        $page['cart'] = null;
        $page['canBuy'] = false;
        $page['url'] = route('admin.products.index');
        $page['cartUrl'] = null;
        $page['cartRemoveUrl'] = null;
        $page['csrf'] = csrf_token();
        $page['currency'] = asset('images/saudi-riyal.svg');
        $page['locale'] = app()->isLocale('ar') ? 'ar-SA' : 'en-SA';
        $page['product']['editUrl'] = $request->user()->can('catalog.products.edit')
            ? route('admin.products.edit', $product)
            : null;

        return view('dashboard.buyer-marketplace', ['config' => $page]);
    }

    public function store(SaveCatalogProduct $request)
    {
        return $this->save($request, new Product);
    }

    public function update(SaveCatalogProduct $request, Product $product)
    {
        return $this->save($request, $product);
    }

    private function save(SaveCatalogProduct $request, Product $product)
    {
        $data = $request->safe()->except(['image', 'remove_image', 'category_ids', 'replace_categories']);
        $data['price'] = ProductInput::cents($data['price']);
        $categoryIds = $request->validated('category_ids') ?? ($request->boolean('replace_categories') ? [] : null);
        $created = ! $product->exists;
        $image = ProductMedia::storeProductImage($request->file('image'));

        try {
            [$product, $previous] = DB::transaction(function () use ($product, $data, $categoryIds, $created, $image, $request) {
                CatalogRules::lock();
                if (! $created) {
                    $product = Product::lockForUpdate()->findOrFail($product->id);
                    abort_if($product->vendor_id !== null || $product->creation_source !== 'legacy', 422, __('product-workflow.use_workflow_editor'));
                } elseif (! ProductApprovalSetting::current()->admin_auto_approve) {
                    throw ValidationException::withMessages(['product' => __('product-workflow.use_workflow_editor')]);
                } elseif (! ProductApprovalSetting::current()->admin_auto_publish) {
                    $data['active'] = false;
                }
                $previous = $product->image_path;
                $before = $product->getAttributes();
                foreach (['price' => 'catalogue.selling-price', 'stock_quantity' => 'catalogue.stock', 'active' => 'catalogue.publish'] as $field => $permission) {
                    if (! array_key_exists($field, $data)) {
                        continue;
                    }
                    $value = match ($field) {
                        'active' => (bool) $data[$field],
                        'stock_quantity' => $data[$field] === null ? null : (int) $data[$field],
                        default => $data[$field],
                    };
                    if ($value !== $product->{$field} && ! ($created && $field === 'active' && ! $value)) {
                        abort_unless($request->user()->can($permission), 403);
                    }
                }
                if (Product::whereKeyNot($product->id ?? 0)->where('sku', $data['sku'])->exists()) {
                    throw ValidationException::withMessages(['sku' => __('validation.unique', ['attribute' => __('catalog.sku')])]);
                }
                if (isset($data['brand_id']) && ! CatalogBrand::whereKey($data['brand_id'])->exists()) {
                    throw ValidationException::withMessages(['brand_id' => __('catalog.relationship_missing')]);
                }
                if (isset($data['unit_id'])) {
                    $unit = CatalogUnit::find($data['unit_id']);
                    if (! $unit) {
                        throw ValidationException::withMessages(['unit_id' => __('catalog.relationship_missing')]);
                    }
                    if (blank($data['unit'] ?? null)) {
                        $data['unit'] = mb_substr($unit->catalogText('name', config('localization.default')), 0, 150);
                    }
                }
                if ($categoryIds !== null && CatalogCategory::whereKey($categoryIds)->count() !== count($categoryIds)) {
                    throw ValidationException::withMessages(['category_ids' => __('catalog.relationship_missing')]);
                }

                $translations = $data['translations'] ?? $product->translations ?? [];
                $default = config('localization.default');
                if (blank($data['category'] ?? null)) {
                    $category = CatalogCategory::findOrFail($categoryIds[0]);
                    $data['category'] = mb_substr($category->catalogText('name', $default), 0, 100);
                }
                $translations[$default] = array_replace($translations[$default] ?? [], [
                    'name' => $data['name'], 'description' => $data['description'],
                ]);
                $data['translations'] = CatalogRules::validateSlugs($product, $translations);
                if ($image || $request->boolean('remove_image')) {
                    $data['image_path'] = $image;
                }
                $product->fill($data)->save();
                if ($categoryIds !== null) {
                    $product->categories()->sync($categoryIds);
                }
                ProductAudit::record($product, $before, $product->getChanges() ?: $product->getAttributes(), $request->user(), 'admin', $created ? 'created' : 'updated', 'admin_manual');
                AdminAction::record($created ? 'product.created' : 'product.updated', $product, $product->name, ['active' => $product->active, 'price' => $product->price]);

                return [$product, $previous];
            });
        } catch (\Throwable $exception) {
            ProductMedia::deleteProductImage($image);
            throw $exception;
        }
        if ($product->image_path !== $previous) {
            ProductMedia::deleteProductImage($previous);
        }

        if ($request->expectsJson()) {
            return (new CatalogProductResource($product->load(['brand', 'categories', 'catalogUnit'])))->response()->setStatusCode($created ? 201 : 200);
        }

        return redirect()->route('admin.products.index')->with('success', __($created ? 'Product created.' : 'Product updated.'));
    }

    public function destroy(Request $request, Product $product)
    {
        $deleted = DB::transaction(function () use ($product) {
            CatalogRules::lock();
            $product = Product::lockForUpdate()->findOrFail($product->id);
            if ($product->vendor_id !== null || $product->creation_source !== 'legacy' || $product->orders()->exists() || \App\Models\ProductImage::where('product_id', $product->id)->exists()) {
                return null;
            }
            AdminAction::record('product.deleted', $product, $product->name);
            $product->delete();

            return $product;
        });
        if (! $deleted) {
            $message = __('catalog.products_in_use');
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['record' => $message]);
            }

            return back()->with('error', $message);
        }
        ProductMedia::deleteProductImage($deleted->image_path);

        return $request->expectsJson() ? response()->noContent() : back()->with('success', __('Product deleted.'));
    }
}
