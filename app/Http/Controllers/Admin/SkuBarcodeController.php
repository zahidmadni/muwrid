<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\Product;
use App\Support\SkuBarcode;
use App\Support\SkuLabelLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SkuBarcodeController extends Controller
{
    private const STATUSES = ['active', 'inactive', 'draft', 'pending', 'approved', 'rejected', 'changes_requested', 'suspended'];
    private const FIELDS = ['id', 'name', 'translations', 'sku'];

    public function index(Request $request)
    {
        $filters = $request->validate($this->filterRules());
        if ($request->expectsJson()) {
            $products = $this->query($filters)->orderByCatalogName()
                ->with('galleryImages:id,product_id,path')
                ->paginate(20, [...self::FIELDS, 'image_path', 'gallery_ids'])
                ->through(fn (Product $product) => [
                    'id' => $product->id, 'name' => $this->name($product), 'sku' => $product->sku,
                    'image' => $product->catalogueThumbnailUrl(),
                    'barcode' => SkuBarcode::encode($product->sku ?? ''),
                ]);

            return response()->json($products);
        }

        return view('admin.catalog.sku-barcodes', ['config' => [
            'urls' => [
                'index' => route('admin.barcodes.index'), 'print' => route('admin.barcodes.print'),
                'export' => route('admin.barcodes.export'),
            ],
            'filters' => $filters,
            'categories' => CatalogCategory::orderByCatalogName()->get(['id', 'translations'])
                ->map(fn (CatalogCategory $category) => ['id' => $category->id, 'name' => $category->catalogText('name')]),
            'brands' => CatalogBrand::orderByCatalogName()->get(['id', 'translations'])
                ->map(fn (CatalogBrand $brand) => ['id' => $brand->id, 'name' => $brand->catalogText('name')]),
            'statuses' => collect(self::STATUSES)->mapWithKeys(fn ($status) => [$status => __('sku-barcode.'.$status)]),
            'labels' => __('sku-barcode'),
            'defaults' => SkuLabelLayout::DEFAULTS,
            'minModule' => SkuLabelLayout::MIN_MODULE,
            'maxLabels' => SkuLabelLayout::MAX_LABELS,
            'locale' => app()->getLocale(),
            'csrf' => csrf_token(),
            'logo' => asset('logo2.webp'),
            'preferenceKey' => 'sku-label-settings:'.$request->user()->id,
        ]]);
    }

    public function print(Request $request)
    {
        [$query, $data] = $this->selection($request, [
            'settings' => ['required', 'array:width,height,paper,barcode_height,alignment,margin,copies,show_name,show_sku,show_logo,show_text'],
            'settings.width' => 'required|numeric|between:25,194',
            'settings.height' => 'required|numeric|between:20,281',
            'settings.paper' => 'required|in:a4,thermal',
            'settings.barcode_height' => 'required|numeric|between:6,80',
            'settings.alignment' => 'required|in:start,center,end',
            'settings.margin' => 'required|numeric|between:0,12',
            'settings.copies' => 'required|integer|between:1,100',
            'settings.show_name' => 'required|boolean',
            'settings.show_sku' => 'required|boolean',
            'settings.show_logo' => 'required|boolean',
            'settings.show_text' => 'required|boolean',
            'copies' => 'sometimes|array|max:2000',
            'copies.*' => 'required|integer|between:1,100',
        ]);
        $settings = $data['settings'];
        [$columns, $rows] = SkuLabelLayout::sheet($settings);
        if ($settings['barcode_height'] + 2 * $settings['margin'] + SkuLabelLayout::headerHeight($settings) > $settings['height']) {
            throw ValidationException::withMessages(['settings' => __('sku-barcode.height_error')]);
        }

        $products = $query->orderBy('id')->limit(SkuLabelLayout::MAX_LABELS + 1)->get(self::FIELDS);
        if ($products->isEmpty()) {
            throw ValidationException::withMessages(['ids' => __('sku-barcode.empty')]);
        }

        $total = 0;
        foreach ($products as $product) {
            $total += $data['copies'][$product->id] ?? $settings['copies'];
            if ($total > SkuLabelLayout::MAX_LABELS) {
                throw ValidationException::withMessages(['ids' => __('sku-barcode.limit', ['count' => SkuLabelLayout::MAX_LABELS])]);
            }
            $barcode = SkuBarcode::encode($product->sku ?? '');
            if (! $barcode || ! SkuLabelLayout::fits($settings, $barcode)) {
                throw ValidationException::withMessages(['settings' => __('sku-barcode.fit_error', ['sku' => $product->sku ?: $this->name($product)])]);
            }
        }

        $labels = function () use ($products, $settings, $data) {
            foreach ($products as $product) {
                $barcode = SkuBarcode::encode($product->sku);
                $label = [
                    'name' => $this->name($product), 'sku' => $product->sku, 'barcode' => $barcode,
                    'module' => min(0.38, ($settings['width'] - 2 * $settings['margin']) / $barcode['width']),
                ];
                for ($i = 0; $i < ($data['copies'][$product->id] ?? $settings['copies']); $i++) {
                    yield $label;
                }
            }
        };

        return response()->stream(fn () => print view('admin.catalog.sku-barcode-print', [
            'settings' => $settings, 'columns' => $columns, 'rows' => $rows, 'total' => $total,
            'labels' => \Illuminate\Support\LazyCollection::make($labels),
        ])->render(), 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function export(Request $request)
    {
        [$query] = $this->selection($request);

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [__('sku-barcode.sku'), __('sku-barcode.product')], escape: '');
            foreach ($query->select(self::FIELDS)->lazyById(250) as $product) {
                $row = [$product->sku ?? '', $this->name($product)];
                fputcsv($file, array_map(fn ($value) => preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value, $row), escape: '');
            }
            fclose($file);
        }, 'mawrid-skus.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function selection(Request $request, array $rules = []): array
    {
        $data = $request->validate($rules + [
            'scope' => 'required|in:selected,matching',
            'ids' => 'required_if:scope,selected|array|max:2000',
            'ids.*' => 'required|integer|min:1|distinct',
            'filters' => 'sometimes|array:q,category,brand,status',
            ...collect($this->filterRules())->mapWithKeys(fn ($rule, $key) => ['filters.'.$key => $rule])->all(),
        ]);
        $query = $data['scope'] === 'selected'
            ? Product::whereKey($data['ids'])
            : $this->query($data['filters'] ?? []);

        return [$query, $data];
    }

    private function filterRules(): array
    {
        return [
            'q' => 'nullable|string|max:200',
            'category' => 'nullable|integer|min:1',
            'brand' => 'nullable|integer|min:1',
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ];
    }

    private function query(array $filters): Builder
    {
        return Product::query()
            ->when($filters['q'] ?? null, fn ($query, $text) => $query->matchingCatalogText($text))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where(fn ($categories) => $categories
                ->where('primary_category_id', $id)->orWhere('subcategory_id', $id)
                ->orWhereHas('categories', fn ($category) => $category->whereKey($id))))
            ->when($filters['brand'] ?? null, fn ($query, $id) => $query->where('brand_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => match ($status) {
                'active', 'inactive' => $query->where('active', $status === 'active'),
                'suspended' => $query->where('operational_status', 'suspended'),
                default => $query->where('approval_status', $status),
            });
    }

    private function name(Product $product): string
    {
        return collect([
            $product->catalogText('name'),
            data_get($product->translations, app()->getLocale().'.name'),
            $product->name,
            ...collect($product->translations)->pluck('name')->all(),
        ])->first(fn ($name) => is_string($name) && trim($name) !== '') ?? __('sku-barcode.unnamed');
    }
}
