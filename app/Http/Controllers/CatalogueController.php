<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalogue\SaveProduct;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductApprovalSetting;
use App\Models\ProductAuditEntry;
use App\Models\ProductChangeRequest;
use App\Models\Vendor;
use App\Services\UploadStorage;
use App\Services\ProductCatalogue\CatalogueListing;
use App\Services\ProductCatalogue\ProductApprovalPolicy;
use App\Services\ProductCatalogue\ProductInput;
use App\Services\ProductCatalogue\ProductDeletion;
use App\Services\ProductCatalogue\ProductMedia;
use App\Services\ProductCatalogue\ProductTags;
use App\Services\ProductCatalogue\ProductVariants;
use App\Services\ProductCatalogue\ProductWorkflow;
use App\Services\CatalogRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogueController extends Controller
{
    public function index(Request $request)
    {

        $mode = $request->route()->defaults['catalogueMode'] ?? 'products';

        if (!$request->expectsJson()) {
            return $this->page($request, $mode);
        }
        $filters                = CatalogueListing::filters($request);
        $query                  = CatalogueListing::scope($request);
        $counts                 = (clone $query)->selectRaw('approval_status, COUNT(*) as aggregate')->groupBy('approval_status')->pluck('aggregate', 'approval_status');
        $counts['total']        = $counts->sum();
        $counts['out_of_stock'] = (clone $query)->whereRaw('(' . CatalogueListing::stock($query) . ') = 0')->count();
        $operations             = (clone $query)->whereIn('operational_status', ['suspended', 'inactive'])
            ->selectRaw('operational_status, COUNT(*) as aggregate')->groupBy('operational_status')->pluck('aggregate', 'operational_status');
        $counts                 = $counts->merge($operations);

        if ($mode === 'approvals' || $mode === 'changes') {
            $kind     = $mode === 'approvals' ? 'new' : 'update';
            $requests = ProductChangeRequest::query()->with(['product.vendor', 'product.brand', 'product.primaryCategory', 'product.catalogUnit', 'product.galleryImages', 'product.tags'])->where('kind', $kind)
                ->whereIn('product_id', (clone $query)->select('id'))
                ->where('status', $filters['status'] ?? 'pending')
                ->when($filters['q'] ?? null, fn($requests, $term) => $requests->whereHas('product', fn($products) => $products->matchingCatalogText($term)))
                ->latest('id')->paginate(20)->through(fn($record) => $this->reviewData($request, $record));

            return response()->json([...$requests->toArray(), 'counts' => $counts]);
        }

        $query->with(['vendor', 'brand', 'primaryCategory', 'subcategory', 'catalogUnit', 'galleryImages', 'tags'])
            ->select('products.*')->selectRaw(CatalogueListing::stock($query) . ' AS catalogue_stock');
        CatalogueListing::apply($query, $filters);
        $records = CatalogueListing::order($query, $filters)
            ->paginate($filters['per_page'] ?? 20)->through(fn(Product $product) => $this->productData($request, $product));

        return response()->json([...$records->toArray(), 'counts' => $counts]);
    }

    public function form(Request $request, ?Product $product = null)
    {
        abort_if($request->attributes->has('catalogueVendor') && $request->attributes->get('catalogueVendorRole') !== 'admin', 403);
        if ($product?->exists) {
            $this->assertOwned($request, $product);
        }

        $vendor = $request->attributes->get('catalogueVendor');
        $editor = $vendor ? ['vendor_name' => $this->vendorOption($vendor)['name'], 'vendor_code' => $this->vendorOption($vendor)['code']] : [];
        if ($product?->exists) {
            $editor = $this->productData($request, $product->load(['vendor', 'brand', 'primaryCategory', 'subcategory', 'catalogUnit', 'galleryImages']));
            $editor['subcategory_name'] = $product->subcategory?->catalogText('name');
            $editor['created_at'] = $product->created_at?->toIso8601String();
            $editor['updated_at'] = $product->updated_at?->toIso8601String();
            $editor['requests'] = ProductChangeRequest::where('product_id', $product->id)->latest('id')->limit(20)->get()
                ->map(fn ($record) => Arr::except($this->reviewData($request, $record, $product), 'product'));
            if (! $vendor && $request->user()->can('catalogue.audit')) {
                $entries = ProductAuditEntry::where('product_id', $product->id);
                $first = (clone $entries)->where('action', 'created')->oldest('id')->value('actor_id');
                $last = $entries->whereIn('action', ['created', 'updated', 'committed', 'controlled'])->latest('id')->value('actor_id');
                $names = \App\Models\User::whereKey(array_filter([$first, $last]))->pluck('name', 'id');
                $editor['created_by'] = $names[$first] ?? null;
                $editor['updated_by'] = $names[$last] ?? null;
            }
        }

        if (! $product?->exists && $request->filled('duplicate')) {
            $sourceId = $request->validate(['duplicate' => 'required|integer|min:1'])['duplicate'];
            $source = Product::with(['vendor', 'brand', 'primaryCategory', 'catalogUnit'])->findOrFail($sourceId);
            $this->assertOwned($request, $source);
            $sourceData = $this->productData($request, $source);
            $copyFields = [...ProductInput::TEXT, 'primary_category_id', 'category_name', 'subcategory_id', 'brand_id',
                'brand_name', 'unit_id', 'unit_name', 'minimum_order', 'units_per_carton', 'weight_kg', 'length_cm',
                'width_cm', 'height_cm', 'vendor_remarks'];
            if (! $vendor) {
                $copyFields[] = 'tags';
                if ($source->vendor_id && Vendor::eligibleForCatalogue()->whereKey($source->vendor_id)->exists()) {
                    $copyFields = [...$copyFields, 'vendor_id', 'vendor_name', 'vendor_code', 'vendor_cost'];
                }
                if ($request->user()->can('catalogue.selling-price')) {
                    $copyFields[] = 'price';
                }
            }
            $editor += Arr::only($sourceData, $copyFields);
            if ($vendor || $request->user()->can('catalogue.selling-price') && $request->user()->can('catalogue.vendor-cost')) {
                $editor['duplicate_variants'] = array_values(array_map(fn ($row) => [
                    ...Arr::only($row, ['options', 'enabled', 'weight_kg', 'length_cm', 'width_cm', 'height_cm']),
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                ], $sourceData['variants'] ?? []));
            }
            $editor['duplicate'] = true;
        }

        return $this->page($request, 'products', $editor);
    }

    public function options(Request $request)
    {
        $options = [
            'categories' => CatalogCategory::where('active', true)->orderByCatalogName()->get()->map(fn ($category) =>
                ['id' => $category->id, 'name' => $category->catalogText('name'), 'parent_id' => $category->parent_id]),
            'brands' => CatalogBrand::where('active', true)->orderByCatalogName()->get()->map(fn ($brand) =>
                ['id' => $brand->id, 'name' => $brand->catalogText('name')]),
            'units' => CatalogUnit::where('active', true)->orderByCatalogName()->get()->map(fn ($unit) =>
                ['id' => $unit->id, 'name' => $unit->catalogText('name')]),
            'tags' => $request->attributes->has('catalogueVendor') ? [] : ProductTags::used(),
            'vendors' => $request->attributes->has('catalogueVendor') ? [] : Vendor::eligibleForCatalogue()->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get()
                ->map(fn ($vendor) => $this->vendorOption($vendor)),
        ];

        return response()->json($options);
    }

    private function vendorOption(Vendor $vendor): array
    {
        return ['id' => $vendor->id, 'name' => app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en,
            'code' => (string) $vendor->id, 'status' => $vendor->status];
    }

    public function store(SaveProduct $request, ProductWorkflow $workflow)
    {
        return $this->save($request, $workflow, null);
    }

    public function update(SaveProduct $request, ProductWorkflow $workflow, Product $product)
    {
        $this->assertOwned($request, $product);

        return $this->save($request, $workflow, $product);
    }

    private function save(SaveProduct $request, ProductWorkflow $workflow, ?Product $product)
    {
        $actor = $request->user();
        $vendor = $request->attributes->get('catalogueVendor');
        $input = $request->safe()->except(['submit', 'draft', 'uploads']);
        $images = [];
        try {
            foreach ($request->file('uploads', []) as $image) {
                $images[] = ProductMedia::stage($image);
            }
            $saved = $vendor
                ? $workflow->vendorSave($vendor, $actor, $product, $input, $request->boolean('submit'), images: $images)
                : $workflow->adminSave($actor, $product, $input, draft: $request->boolean('draft'), images: $images, requireVendor: $request->has('draft'));
        } catch (\Throwable $exception) {
            ProductMedia::discard($images);
            throw $exception;
        }

        return response()->json($this->productData($request, $saved->load('vendor')), $product ? 200 : 201);
    }

    public function review(Request $request, ProductWorkflow $workflow)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:50', 'ids.*' => 'integer|distinct|min:1',
            'decision' => 'required|in:approved,rejected,changes_requested',
            'reason' => 'required_unless:decision,approved|nullable|string|max:2000',
        ]);
        $permission = match ($data['decision']) {
            'approved' => 'catalogue.approve', 'rejected' => 'catalogue.reject', 'changes_requested' => 'catalogue.request-changes',
        };
        abort_unless($request->user()->can($permission), 403);
        $workflow->review($request->user(), $data['ids'], $data['decision'], $data['reason'] ?? null);

        return response()->noContent();
    }

    public function control(Request $request, ProductWorkflow $workflow, Product $product)
    {
        $fields = $request->validate([
            'active' => 'sometimes|required|boolean',
            'operational_status' => ['sometimes', 'required', Rule::in(ProductWorkflow::OPERATIONS)],
        ]);
        foreach (['active' => 'catalogue.publish', 'operational_status' => 'catalogue.suspend'] as $field => $permission) {
            if (array_key_exists($field, $fields)) {
                abort_unless($request->user()->can($permission), 403);
            }
        }
        $workflow->control($request->user(), $product, $fields);

        return response()->noContent();
    }

    public function bulkControl(Request $request, ProductWorkflow $workflow)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:50', 'ids.*' => 'required|integer|distinct|min:1',
            'operational_status' => ['required', Rule::in(ProductWorkflow::OPERATIONS)],
        ]);
        abort_unless($request->user()->can('catalogue.suspend'), 403);

        DB::transaction(function () use ($data, $request, $workflow) {
            CatalogRules::lock();
            $products = Product::whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.selection_changed')]);
            }
            foreach ($products as $product) {
                $workflow->control($request->user(), $product, ['operational_status' => $data['operational_status']]);
            }
        }, 3);

        return response()->noContent();
    }

    public function bulkDestroy(Request $request)
    {
        // As many as one import file can add.
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|distinct|min:1',
        ]);
        abort_unless($request->user()->can('catalog.products.delete'), 403);

        $images = DB::transaction(function () use ($data) {
            CatalogRules::lock();
            $products = Product::whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.selection_changed')]);
            }
            $used = ProductDeletion::inUse($products);
            if ($used->isNotEmpty()) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.bulk_delete_unavailable', [
                    'products' => $used->map(fn ($product) => $product->sku ?: $product->catalogText('name'))->implode(', '),
                ])]);
            }

            return ProductDeletion::delete($products);
        }, 3);
        ProductDeletion::discardFiles($images);

        return response()->noContent();
    }

    public function audit(Request $request, Product $product)
    {
        $this->assertOwned($request, $product);
        $vendor = $request->attributes->get('catalogueVendor');
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;
        $records = ProductAuditEntry::where('product_id', $product->id)
            ->when($vendor, fn ($query) => $query->where('vendor_id', $vendor->id)->whereNotIn('field', ['admin_notes', 'vendor_id', 'actor_id', 'tags']))
            ->when(! $vendor && ! $request->user()->can('catalogue.vendor-cost'), fn ($query) => $query->whereNotIn('field', ['vendor_cost', 'variants']))
            ->when(! $vendor && ! $request->user()->canAny(['catalogue.approve', 'catalog.products.edit']), fn ($query) => $query->where('field', '!=', 'admin_notes'))
            ->when($search, fn ($query) => $query->where(fn ($matches) => $matches->whereLike('field', "%{$search}%")->orWhereLike('action', "%{$search}%")))
            ->latest('id')->paginate(20)->through(fn ($record) => $vendor ? $record->makeHidden('actor_id') : $record);

        return response()->json($records);
    }

    public function settings(Request $request)
    {
        abort_unless($request->expectsJson(), 404);

        return response()->json(ProductApprovalSetting::current());
    }

    public function saveSettings(Request $request)
    {
        abort_unless($request->expectsJson(), 404);
        $data = $request->validate([
            'admin_auto_approve' => 'required|boolean', 'admin_auto_publish' => 'required|boolean', 'require_stock' => 'required|boolean',
            'rules' => ['present', 'array:'.implode(',', ProductApprovalPolicy::FIELDS)],
            'rules.*' => 'array:mode,threshold', 'rules.*.mode' => ['required', Rule::in(ProductApprovalPolicy::MODES)],
            'rules.*.threshold' => 'nullable|integer|min:0|max:99999999',
        ]);
        foreach ($data['rules'] as $field => $rule) {
            if (in_array($rule['mode'], ['absolute', 'percent'], true) && ($field !== 'vendor_cost' || ! isset($rule['threshold']))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['rules.'.$field => __('product-workflow.invalid_threshold')]);
            }
        }
        DB::transaction(function () use ($data) {
            \App\Services\CatalogRules::lock();
            ProductApprovalSetting::current()->fill($data)->save();
        });

        return response()->noContent();
    }

    public function notifications(Request $request)
    {
        return response()->json($request->user()->notifications()->whereIn('type', [
            \App\Notifications\CatalogueDecision::class, \App\Notifications\CatalogueImportFinished::class,
        ])->latest()->paginate(15)->through(fn ($entry) => [
            'id' => $entry->id, 'created_at' => $entry->created_at,
            ...$entry->data, 'url' => route($entry->data['route']),
        ]));
    }

    private function assertOwned(Request $request, Product $product): void
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_if($vendor && $product->vendor_id !== $vendor->id, 404);
    }

    private function productData(Request $request, Product $product): array
    {
        $vendor = $request->attributes->get('catalogueVendor');
        $values = ProductWorkflow::snapshot($product);
        if ($vendor || ! $request->user()->can('catalogue.vendor-cost')) {
            if (! $vendor) {
                unset($values['vendor_cost']);
            }
        }
        if ($vendor || ! $request->user()->canAny(['catalogue.approve', 'catalog.products.edit'])) {
            unset($values['admin_notes']);
        }
        if ($vendor) {
            unset($values['tags']);
        }
        $values['variants'] = ProductVariants::display($values['variants'], $vendor || $request->user()->can('catalogue.vendor-cost'));
        foreach (['price', 'vendor_cost'] as $price) {
            if (array_key_exists($price, $values)) {
                $values[$price] = ProductInput::money($values[$price]);
            }
        }

        return $values + [
            'id' => $product->id, 'label' => $product->catalogText('name'), 'approval_status' => $product->approval_status,
            'operational_status' => $product->operational_status, 'active' => $product->active,
            'vendor_code' => $product->vendor_id ? (string) $product->vendor_id : null,
            'vendor_name' => $product->vendor ? (app()->isLocale('ar') ? $product->vendor->name_ar : $product->vendor->name_en) : null,
            'category_name' => $product->primaryCategory?->catalogText('name'),
            'subcategory_name' => $product->relationLoaded('subcategory') ? $product->subcategory?->catalogText('name') : null,
            'updated_at' => $product->updated_at?->toIso8601String(),
            'catalogue_stock' => $product->catalogue_stock === null ? null : (int) $product->catalogue_stock,
            'brand_name' => $product->brand?->catalogText('name'),
            'unit_name' => $product->catalogUnit?->catalogText('name') ?? $product->unit,
            'creation_source' => $product->creation_source,
            'gallery_urls' => (object) $product->galleryUrls(),
            'thumbnail_url' => $product->catalogueThumbnailUrl(),
            'legacy_image' => $product->image_path ? UploadStorage::url($product->image_path) : null,
        ];
    }

    private function reviewData(Request $request, ProductChangeRequest $record, ?Product $product = null): array
    {
        $vendor = $request->attributes->has('catalogueVendor');
        $hidden = $vendor ? ['admin_notes', 'vendor_id', 'tags'] : ($request->user()->can('catalogue.vendor-cost') ? [] : ['vendor_cost', 'variants']);

        return [
            'id' => $record->id, ...($product ? [] : ['product' => $this->productData($request, $record->product)]),
            'existing' => Arr::except($record->existing_values, $hidden), 'proposed' => Arr::except($record->proposed_values, $hidden),
            'status' => $record->status, 'reason' => $record->reason, 'created_at' => $record->created_at, 'reviewed_at' => $record->reviewed_at,
        ];
    }

    private function page(Request $request, string $mode, ?array $editor = null)
    {
        $user = $request->user();
        $vendor = $request->attributes->get('catalogueVendor');
        $names = 'admin.catalogue.';
        $manage = $vendor && $request->attributes->get('catalogueVendorRole') === 'admin';

        return view('catalogue.workflow', [
            'workflow' => [
                'mode' => $mode, 'vendor' => (bool) $vendor, 'editor' => $editor, 'csrf' => csrf_token(),
                'labels' => __('product-workflow') + ['editor' => __('product-editor'), 'workspace' => __('catalogue-workspace')], 'fields' => ProductApprovalPolicy::FIELDS,
                'locale' => app()->getLocale(),
                'lowStock' => config('product_catalogue.low_stock', 10),
                'preferences' => $user->catalogue_preferences[$vendor ? 'vendor' : 'admin'] ?? [],
                'currencySymbol' => asset('images/saudi-riyal.svg'),
                'imports' => [
                    'csrf' => csrf_token(), 'labels' => __('product-workflow'),
                    'vendors' => $vendor ? null : \App\Services\ProductCatalogue\CatalogueImport::vendorChoices(),
                    'editor' => \App\Services\ProductCatalogue\CatalogueImport::editor((bool) $vendor, $vendor || $user->can('catalogue.vendor-cost')),
                    'atomicLimit' => config('product_catalogue.atomic_rows'),
                    'limits' => ['mb' => intdiv(config('product_catalogue.upload_kilobytes'), 1024), 'rows' => config('product_catalogue.max_rows')],
                    'download' => $manage || (! $vendor && $user->can('catalogue.download-import')),
                    'urls' => [
                        'index' => route($names.'imports.index'),
                        'template' => route($names.'imports.template'),
                        'store' => route($names.'imports.store'),
                    ],
                ],
                'permissions' => [
                    'create' => $manage || (! $vendor && $user->can('catalog.products.create')),
                    'edit' => $manage || (! $vendor && $user->can('catalog.products.edit')),
                    'cost' => $manage || (! $vendor && $user->can('catalogue.vendor-cost')),
                    'price' => ! $vendor && $user->can('catalogue.selling-price'),
                    'stock' => $manage || (! $vendor && $user->can('catalogue.stock')),
                    'publish' => ! $vendor && $user->can('catalogue.publish'), 'suspend' => ! $vendor && $user->can('catalogue.suspend'),
                    'audit' => (bool) $vendor || $user->can('catalogue.audit'),
                    'approved' => ! $vendor && $user->can('catalogue.approve'),
                    'rejected' => ! $vendor && $user->can('catalogue.reject'),
                    'changes_requested' => ! $vendor && $user->can('catalogue.request-changes'),
                    'delete' => ! $vendor && $user->can('catalog.products.delete'),
                    'bulk_edit' => ! $vendor && $user->can('catalog.products.edit') && $user->can('catalogue.bulk-update'),
                    'see_cost' => CatalogueListing::canSeeCost($request),
                    'import_new' => (bool) $manage || (! $vendor && $user->can('catalogue.import') && $user->can('catalog.products.create')),
                    'import_bulk' => (bool) $manage || (! $vendor && $user->can('catalogue.bulk-update') && $user->can('catalog.products.edit')),
                    'import_history' => (bool) $vendor || $user->can('catalogue.import-history'),
                ],
                'urls' => [
                    'index' => route($names.'products'),
                    'list' => route($names.(in_array($mode, ['approvals', 'changes'], true) ? $mode : 'products')),
                    'create' => route($names.'create'),
                    'edit' => route($names.'edit', ['product' => '__ID__']),
                    'options' => route($names.'options'),
                    'filterOptions' => route($names.'filter-options'),
                    'export' => route($names.'export'),
                    'preferences' => route($names.'preferences'),
                    'bulk' => $vendor ? null : route($names.'bulk'),
                    'createCategory' => ! $vendor && $user->can('catalog.categories.create') ? route('admin.categories.store') : null,
                    'createBrand' => ! $vendor && $user->can('catalog.brands.create') ? route('admin.brands.store') : null,
                    'review' => $vendor ? null : route($names.'review'),
                    'notifications' => route($names.'notifications'),
                    'import_new' => route($names.'imports.new'),
                    'import_bulk' => route($names.'imports.bulk'),
                    'bulkControl' => $vendor ? null : route($names.'bulk-control'),
                    'bulkDelete' => $vendor ? null : route($names.'bulk-destroy'),
                ],
            ],
        ]);
    }
}
