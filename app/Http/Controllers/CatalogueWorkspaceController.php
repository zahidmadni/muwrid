<?php

namespace App\Http\Controllers;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductChangeRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CatalogRules;
use App\Services\ProductCatalogue\CatalogueListing;
use App\Services\ProductCatalogue\ProductInput;
use App\Services\ProductCatalogue\ProductWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogueWorkspaceController extends Controller
{
    private const COLUMNS = ['product', 'identifiers', 'category', 'vendor', 'brand', 'unit', 'price', 'cost', 'stock', 'type', 'status', 'updated'];

    public function options(Request $request)
    {
        return response()->json([
            'vendors' => $request->attributes->has('catalogueVendor') ? [] : Vendor::orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')
                ->get(['id', 'name_en', 'name_ar'])->map(fn ($vendor) => ['id' => $vendor->id, 'name' => app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en]),
            'categories' => CatalogCategory::orderByCatalogName()->get()->map(fn ($item) => [
                'id' => $item->id, 'name' => $item->catalogText('name'), 'parent_id' => $item->parent_id,
            ]),
            'brands' => CatalogBrand::orderByCatalogName()->get()->map(fn ($item) => ['id' => $item->id, 'name' => $item->catalogText('name')]),
            'units' => CatalogUnit::orderByCatalogName()->get()->map(fn ($item) => ['id' => $item->id, 'name' => $item->catalogText('name')]),
        ]);
    }

    public function preferences(Request $request)
    {
        $display = [
            'view' => 'required|in:table,grid', 'density' => 'required|in:compact,comfortable', 'gridDensity' => 'required|in:compact,comfortable',
            'perPage' => 'required|in:25,50,100', 'sort' => 'required|in:id,name,price,stock,updated_at,approval_status',
            'direction' => 'required|in:asc,desc', 'summaries' => 'required|boolean',
            'columns' => 'required|array|list|max:12', 'columns.*' => ['required', 'distinct', Rule::in(self::COLUMNS)],
        ];
        $rules = [
            'display' => 'required|array:'.implode(',', array_filter(array_keys($display), fn ($key) => ! str_contains($key, '.'))),
            'views' => 'present|array|list|max:20',
            'views.*' => 'array:id,name,filters,display',
            'views.*.id' => 'required|string|alpha_dash|max:80|distinct',
            'views.*.name' => 'required|string|max:80',
            'views.*.filters' => 'present|array|max:50',
            'views.*.display' => 'required|array:'.implode(',', array_filter(array_keys($display), fn ($key) => ! str_contains($key, '.'))),
            'defaultView' => 'present|nullable|string|max:80',
        ];
        foreach ($display as $field => $rule) {
            $rules['display.'.$field] = $rule;
            $rules['views.*.display.'.$field] = $rule;
        }
        $state = $request->validate($rules);
        $viewIds = array_column($state['views'], 'id');
        if ($state['defaultView'] !== null && ! in_array($state['defaultView'], $viewIds, true)) {
            throw ValidationException::withMessages(['defaultView' => __('product-workflow.selection_changed')]);
        }
        foreach ($state['views'] as &$view) {
            $view['filters'] = Validator::make($view['filters'], CatalogueListing::rules())->validate();
        }
        unset($view);
        $portal = $request->attributes->has('catalogueVendor') ? 'vendor' : 'admin';
        DB::transaction(function () use ($request, $portal, $state) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $user->forceFill(['catalogue_preferences' => array_replace($user->catalogue_preferences ?? [], [$portal => $state])])->save();
        });

        return response()->noContent();
    }

    public function export(Request $request)
    {
        $filters = CatalogueListing::filters($request, [
            'ids' => 'sometimes|array|list|min:1|max:500', 'ids.*' => 'required|integer|distinct|min:1',
        ]);
        $query = CatalogueListing::scope($request)->select([
            'id', 'name', 'translations', 'sku', 'vendor_sku', 'barcode', 'price', 'vendor_cost', 'approval_status', 'active', 'updated_at',
        ]);
        if (isset($filters['ids'])) {
            $query->whereKey($filters['ids']);
        } else {
            CatalogueListing::apply($query, $filters);
        }
        $query->selectRaw(CatalogueListing::stock($query).' AS catalogue_stock');
        $cost = CatalogueListing::canSeeCost($request);

        return response()->streamDownload(function () use ($query, $cost) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $header = ['Product', 'MUWRID SKU', 'Vendor SKU', 'Barcode', 'Price (SAR)', ...($cost ? ['Vendor cost (SAR)'] : []),
                'Stock', 'Approval status', 'Published', 'Updated'];
            fputcsv($output, $header, escape: '');
            foreach ($query->lazyById(250) as $product) {
                $row = [
                    $product->catalogText('name'), $product->sku, $product->vendor_sku, $product->barcode, ProductInput::money($product->price),
                    ...($cost ? [ProductInput::money($product->vendor_cost)] : []), $product->catalogue_stock,
                    $product->approval_status, (int) $product->active, $product->updated_at?->toIso8601String(),
                ];
                fputcsv($output, array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'".$value : $value, $row), escape: '');
            }
            fclose($output);
        }, 'catalogue-products.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function bulk(Request $request, ProductWorkflow $workflow)
    {
        $data = $request->validate([
            'ids' => 'present_without:matching|prohibits:matching|array|list|min:1|max:500', 'ids.*' => 'required|integer|distinct|min:1',
            'matching' => 'present_without:ids|array',
            'action' => 'required|in:approved,rejected,changes_requested,publish,unpublish,suspend,deactivate,reactivate,price,stock,category,brand',
            'reason' => 'required_if:action,rejected,changes_requested|nullable|string|max:2000',
        ]);
        if (array_key_exists('ids', $data) === array_key_exists('matching', $data)) {
            throw ValidationException::withMessages(['ids' => __('product-workflow.selection_changed')]);
        }
        $action = $data['action'];
        $actor = $request->user();
        $filterRequest = $request->duplicate(query: [], request: $data['matching'] ?? []);
        $filterRequest->setJson(new \Symfony\Component\HttpFoundation\InputBag($data['matching'] ?? []));
        $filters = isset($data['matching']) ? CatalogueListing::filters($filterRequest) : [];
        $permissions = [
            'approved' => 'catalogue.approve', 'rejected' => 'catalogue.reject', 'changes_requested' => 'catalogue.request-changes',
            'publish' => 'catalogue.publish', 'unpublish' => 'catalogue.publish', 'suspend' => 'catalogue.suspend',
            'deactivate' => 'catalogue.suspend', 'reactivate' => 'catalogue.suspend',
            'price' => 'catalogue.selling-price', 'stock' => 'catalogue.stock', 'category' => 'catalog.products.edit', 'brand' => 'catalog.products.edit',
        ];
        abort_unless($actor->can($permissions[$action]), 403);
        $field = ['price' => 'price', 'stock' => 'stock_quantity', 'category' => 'primary_category_id', 'brand' => 'brand_id'][$action] ?? null;
        $patch = [];
        if ($field) {
            abort_unless($actor->can('catalog.products.edit') && $actor->can('catalogue.bulk-update'), 403);
            $patch = $request->validate([$field => ProductInput::rules(false)[$field]]);
            if (! array_key_exists($field, $patch) || $patch[$field] === null && $field !== 'brand_id') {
                throw ValidationException::withMessages([$field => __('validation.required', ['attribute' => __('product-workflow.fields.'.$field)])]);
            }
        }
        $count = DB::transaction(function () use ($data, $action, $filters, $workflow, $actor, $field, $patch) {
            CatalogRules::lock();
            $query = Product::query();
            if (isset($data['matching'])) {
                CatalogueListing::apply($query, $filters);
            } else {
                $query->whereKey($data['ids']);
            }
            $products = $query->orderBy('id')->limit(51)->lockForUpdate()->get();
            if ($products->count() > 50) {
                throw ValidationException::withMessages(['ids' => __('catalogue-workspace.bulk_limit', ['max' => 50])]);
            }
            if ($products->isEmpty() || isset($data['ids']) && $products->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => __('product-workflow.selection_changed')]);
            }
            if (in_array($action, ['approved', 'rejected', 'changes_requested'], true)) {
                $requests = ProductChangeRequest::whereIn('product_id', $products->modelKeys())->where('status', 'pending')->pluck('id', 'product_id');
                if ($requests->count() !== $products->count()) {
                    throw ValidationException::withMessages(['ids' => __('catalogue-workspace.pending_only')]);
                }
                $workflow->review($actor, $requests->values()->all(), $action, $data['reason'] ?? null);

                return $products->count();
            }
            foreach ($products as $product) {
                if ($field) {
                    if (in_array($field, ['price', 'stock_quantity'], true) && $product->variants) {
                        throw ValidationException::withMessages([$field => __('catalogue-workspace.variant_bulk')]);
                    }
                    $changes = $patch;
                    if ($field === 'primary_category_id' && (int) $changes[$field] !== $product->primary_category_id) {
                        $changes['subcategory_id'] = null;
                    }
                    $workflow->adminSave($actor, $product, $changes, draft: $product->approval_status === 'draft');
                } else {
                    $workflow->control($actor, $product, match ($action) {
                        'publish' => ['active' => true], 'unpublish' => ['active' => false],
                        'suspend' => ['operational_status' => 'suspended'], 'deactivate' => ['operational_status' => 'inactive'],
                        'reactivate' => ['operational_status' => 'active'],
                    });
                }
            }

            return $products->count();
        }, 3);

        return response()->json(['count' => $count]);
    }
}
