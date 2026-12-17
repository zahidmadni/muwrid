<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\Company;
use App\Models\Product;
use App\Models\PromotionalOffer;
use App\Services\CatalogRules;
use App\Services\Promotions\OfferTargets;
use App\Services\Promotions\PromotionPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PromotionalOfferController extends Controller
{
    private const STATUSES = ['draft', 'active', 'scheduled', 'expired', 'inactive'];

    public function __construct(private readonly OfferTargets $targets, private readonly PromotionPricing $pricing) {}

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.catalog.promotional-offers', ['config' => [
                'url' => route('admin.promotional-offers.index'),
                'csrf' => csrf_token(), 'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA', 'timezone' => config('app.default_timezone'),
                'labels' => __('promotional-offers'), 'marketLabels' => __('buyer-marketplace'),
                'currency' => asset('images/saudi-riyal.svg'),
                'types' => PromotionalOffer::TYPES, 'statuses' => self::STATUSES,
                'permissions' => [
                    'create' => $request->user()->can('catalog.products.create'),
                    'edit' => $request->user()->can('catalog.products.edit'),
                    'publish' => $request->user()->can('catalogue.publish'),
                    'delete' => $request->user()->can('catalog.products.delete'),
                ],
                'storageKey' => 'mawrid-offers:'.$request->user()->id,
            ]]);
        }

        $filters = $request->validate([
            'q' => 'nullable|string|max:150', 'type' => ['nullable', Rule::in(PromotionalOffer::TYPES)],
            'status' => ['nullable', Rule::in(self::STATUSES)], 'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'page' => 'nullable|integer|min:1|max:100000',
        ]);
        $query = PromotionalOffer::query()
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->matchingCatalogText($term))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->withStatus($status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('ends_at', '>=', \Illuminate\Support\Carbon::parse($date, config('app.default_timezone'))->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('starts_at', '<=', \Illuminate\Support\Carbon::parse($date, config('app.default_timezone'))->endOfDay()->utc()));

        return response()->json([
            'offers' => $query->latest('id')->paginate(15)->through($this->row(...)),
            'counts' => ['total' => PromotionalOffer::count()] + collect(self::STATUSES)
                ->mapWithKeys(fn ($status) => [$status => PromotionalOffer::withStatus($status)->count()])->all(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(PromotionalOffer $offer)
    {
        return response()->json($this->row($offer) + [
            'translations' => $offer->translations, 'priority' => $offer->priority,
            'audience' => $offer->audience, 'buyer_limit' => $offer->buyer_limit,
            'show_badge' => $offer->show_badge, 'step' => $offer->step, 'revision' => $offer->revision,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function options(Request $request)
    {
        $type = $request->validate(['kind' => 'required|in:categories,brands,companies,groups', 'q' => 'nullable|string|max:150', 'ids' => 'nullable|string|max:6000'])['kind'];
        $term = $request->input('q', '');
        $ids = array_filter(explode(',', $request->string('ids')->toString()));
        if ($type === 'groups') {
            return response()->json(['data' => Company::whereNotNull('plan')->when($term, fn ($query) => $query->where('plan', 'like', '%'.$term.'%'))
                ->distinct()->orderBy('plan')->limit(100)->pluck('plan')->map(fn ($plan) => ['id' => $plan, 'name' => $plan])]);
        }
        $query = match ($type) {
            'categories' => CatalogCategory::query(),
            'brands' => CatalogBrand::query(),
            'companies' => Company::query(),
        };
        $query->when($ids, fn ($query) => $query->whereKey(array_map('intval', $ids)));
        if ($type === 'companies') {
            $query->when($term, fn ($query) => $query->where('name', 'like', '%'.$term.'%'))->orderBy('name')->orderBy('id');
        } else {
            $query->when($term, fn ($query) => $query->matchingCatalogText($term))->orderByCatalogName();
        }

        return response()->json($query->simplePaginate(20)->through(fn ($record) => [
            'id' => $record->id, 'name' => $type === 'companies' ? $record->name : $record->catalogText('name'),
        ]));
    }

    public function products(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:150', 'page' => 'nullable|integer|min:1|max:100000']);
        $products = Product::visibleToCustomers()->with('galleryImages')
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where(fn (Builder $match) => $match
                ->matchingCatalogText($term)
                ->orWhereHas('brand', fn ($brand) => $brand->matchingCatalogText($term))
                ->orWhereHas('primaryCategory', fn ($category) => $category->matchingCatalogText($term))
                ->orWhereHas('subcategory', fn ($category) => $category->matchingCatalogText($term))
                ->orWhereHas('categories', fn ($category) => $category->matchingCatalogText($term))))
            ->orderByCatalogName()->simplePaginate(12)->through($this->product(...));

        return response()->json($products);
    }

    public function preview(Request $request)
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $fields = $this->fields($request, false);
        $offer = new PromotionalOffer($fields);
        $targets = $offer->targets;
        $targets['categories'] = $this->targets->categories($targets['categories'] ?? []);
        $offer->targets = $targets;
        $query = $this->targets->products(Product::visibleToCustomers(), $fields['targets']);
        $quantity = max(1, $offer->rules['min_qty'] ?? 1, ($offer->rules['buy_qty'] ?? 0) + ($offer->rules['free_qty'] ?? 0));
        $products = $query->with('galleryImages', 'categories')->orderByCatalogName()->paginate(8)->through(function (Product $product) use ($offer, $quantity) {
            $minimumFromOrder = isset($offer->rules['min_order']) && $product->price > 0
                ? (int) ceil($offer->rules['min_order'] / $product->price) : 1;
            $units = min(1000000, max($quantity, $product->minimum_order, $minimumFromOrder));
            $line = $this->pricing->preview($product, new Collection([$offer]), $units);
            $display = $this->product($product);

            return $display + [
                'originalPrice' => $product->price, 'promotionalPrice' => intdiv($line['net'] + intdiv($units, 2), $units),
                'savings' => $line['discount'], 'previewQuantity' => $units,
                'promotion' => $line['offers'][0] ?? null,
            ];
        });

        return response()->json($products);
    }

    public function store(Request $request)
    {
        return $this->save($request, new PromotionalOffer);
    }

    public function update(Request $request, PromotionalOffer $offer)
    {
        return $this->save($request, $offer);
    }

    public function duplicate(Request $request, PromotionalOffer $offer)
    {
        $draft = $offer->replicate(['published_at', 'enabled', 'usage_count', 'starts_at', 'ends_at', 'revision']);
        $draft->fill(['step' => 1, 'enabled' => false, 'revision' => 1, 'usage_count' => 0])->save();
        AdminAction::record('promotion.duplicated', $draft, $draft->catalogText('name') ?? '');

        return response()->json(['id' => $draft->id], 201);
    }

    public function activate(Request $request, PromotionalOffer $offer)
    {
        return $this->change($request, $offer, true);
    }

    public function deactivate(Request $request, PromotionalOffer $offer)
    {
        return $this->change($request, $offer, false);
    }

    public function destroy(Request $request, PromotionalOffer $offer)
    {
        DB::transaction(function () use ($request, $offer) {
            CatalogRules::lock();
            $record = $this->locked($request, $offer);
            $record->delete();
            AdminAction::record('promotion.deleted', $record, $record->catalogText('name') ?? '');
        }, 3);

        return response()->noContent();
    }

    private function save(Request $request, PromotionalOffer $offer)
    {
        $publish = $request->boolean('publish');
        if ($publish) {
            abort_unless($request->user()->can('catalogue.publish'), 403);
        }
        $fields = $this->fields($request, $publish);

        $record = DB::transaction(function () use ($request, $offer, $publish, $fields) {
            CatalogRules::lock();
            $record = $offer->exists ? $this->locked($request, $offer) : $offer;
            if (! $publish && $record->published_at) {
                throw ValidationException::withMessages(['publish' => __('promotional-offers.publish_required')]);
            }
            $record->fill($fields);
            if ($publish) {
                $this->validatePublishing($record);
                $record->published_at ??= now();
                $record->enabled = true;
                $record->step = 4;
            }
            $record->revision = $record->exists ? $record->revision + 1 : 1;
            $record->save();
            AdminAction::record($publish ? 'promotion.published' : 'promotion.draft_saved', $record, $record->catalogText('name') ?? '');

            return $record;
        }, 3);

        return response()->json($this->row($record) + ['revision' => $record->revision], $offer->wasRecentlyCreated ? 201 : 200);
    }

    private function change(Request $request, PromotionalOffer $offer, bool $enabled)
    {
        $record = DB::transaction(function () use ($request, $offer, $enabled) {
            CatalogRules::lock();
            $record = $this->locked($request, $offer);
            if (! $record->published_at) {
                throw ValidationException::withMessages(['publish' => __('promotional-offers.publish_required')]);
            }
            if ($enabled) {
                $this->validatePublishing($record);
            }
            $record->fill(['enabled' => $enabled, 'revision' => $record->revision + 1])->save();
            AdminAction::record($enabled ? 'promotion.activated' : 'promotion.deactivated', $record, $record->catalogText('name') ?? '');

            return $record;
        }, 3);

        return response()->json($this->row($record));
    }

    private function locked(Request $request, PromotionalOffer $offer): PromotionalOffer
    {
        $revision = $request->validate(['revision' => 'required|integer|min:1'])['revision'];
        $locked = PromotionalOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
        abort_unless($locked->revision === (int) $revision, 409, __('promotional-offers.changed'));

        return $locked;
    }

    private function validatePublishing(PromotionalOffer $offer): void
    {
        if (! $offer->ends_at?->isFuture() || ! $offer->starts_at || $offer->ends_at->lte($offer->starts_at)) {
            throw ValidationException::withMessages(['ends_at' => __('promotional-offers.date_error')]);
        }
        $products = $this->targets->products(Product::visibleToCustomers(), $offer->targets);
        if (! (clone $products)->exists()) {
            throw ValidationException::withMessages(['targets' => __('promotional-offers.target_error')]);
        }
        if (in_array($offer->type, ['fixed', 'special'], true) && (clone $products)->where('price', $offer->type === 'fixed' ? '<' : '<=', $offer->rules['value'])->exists()) {
            throw ValidationException::withMessages(['rules.value' => __('promotional-offers.price_error')]);
        }
        $others = PromotionalOffer::whereKeyNot($offer->id)->whereNotNull('published_at')->where('enabled', true)
            ->where('priority', $offer->priority)->where('starts_at', '<', $offer->ends_at)->where('ends_at', '>', $offer->starts_at);
        foreach ($others->cursor() as $other) {
            if ($this->audiencesOverlap($offer->audience, $other->audience)
                && $this->targets->products(clone $products, $other->targets)->exists()) {
                throw ValidationException::withMessages(['priority' => __('promotional-offers.overlap', ['offer' => $other->catalogText('name')])]);
            }
        }
    }

    private function audiencesOverlap(array $a, array $b): bool
    {
        if ($a['mode'] === 'all' || $b['mode'] === 'all') {
            return true;
        }
        if ($a['mode'] === $b['mode']) {
            return array_intersect($a[$a['mode']], $b[$b['mode']]) !== [];
        }
        [$companies, $groups] = $a['mode'] === 'companies' ? [$a, $b] : [$b, $a];

        return Company::whereKey($companies['companies'])->whereIn('plan', $groups['groups'])->exists();
    }

    private function fields(Request $request, bool $publish): array
    {
        $required = $publish ? 'required' : 'nullable';
        $type = $request->input('type');
        $percentage = in_array($type, ['percentage', 'bulk'], true);
        $fields = $request->validate([
            'type' => ['required', Rule::in(PromotionalOffer::TYPES)],
            'translations' => 'required|array:en,ar',
            'translations.en' => 'required|array:name,description', 'translations.ar' => 'required|array:name,description',
            'translations.en.name' => $required.'|string|max:160', 'translations.ar.name' => $required.'|string|max:160',
            'translations.*.description' => 'nullable|string|max:2000',
            'starts_at' => $required.'|date', 'ends_at' => $required.'|date'.($request->filled('starts_at') ? '|after:starts_at' : ''),
            'show_badge' => 'required|boolean',
            'targets' => 'required|array:mode,products,categories,brands,excluded',
            'targets.mode' => 'required|in:all,selected',
            'targets.products' => 'present|array|list|max:500', 'targets.products.*' => 'integer|distinct|min:1',
            'targets.categories' => 'present|array|list|max:100', 'targets.categories.*' => 'integer|distinct|min:1',
            'targets.brands' => 'present|array|list|max:100', 'targets.brands.*' => 'integer|distinct|min:1',
            'targets.excluded' => 'present|array|list|max:500', 'targets.excluded.*' => 'integer|distinct|min:1',
            'audience' => 'required|array:mode,companies,groups', 'audience.mode' => 'required|in:all,companies,groups',
            'audience.companies' => 'present|array|list|max:500', 'audience.companies.*' => 'integer|distinct|min:1',
            'audience.groups' => 'present|array|list|max:100', 'audience.groups.*' => 'string|distinct|max:60',
            'rules' => 'required|array:value,min_qty,min_order,max_discount,buy_qty,free_qty,stack,exclude_promoted',
            'rules.value' => ($publish && $type !== 'bogo' ? 'required' : 'nullable').'|integer|min:1|max:'.($percentage ? 10000 : 4294967295),
            'rules.min_qty' => ($publish && $type === 'bulk' ? 'required' : 'nullable').'|integer|between:'.($type === 'bulk' ? 2 : 1).',1000000',
            'rules.min_order' => 'nullable|integer|between:1,4294967295',
            'rules.max_discount' => 'nullable|integer|between:1,4294967295',
            'rules.buy_qty' => ($publish && $type === 'bogo' ? 'required' : 'nullable').'|integer|between:1,500000',
            'rules.free_qty' => ($publish && $type === 'bogo' ? 'required' : 'nullable').'|integer|between:1,500000',
            'rules.stack' => 'required|boolean', 'rules.exclude_promoted' => 'required|boolean',
            'priority' => 'required|integer|between:0,10000', 'usage_limit' => 'nullable|integer|between:1,1000000000',
            'buyer_limit' => 'nullable|integer|between:1,1000000000', 'step' => 'required|integer|between:1,4',
        ]);
        foreach (['products', 'categories', 'brands', 'excluded'] as $key) {
            $fields['targets'][$key] = array_map('intval', $fields['targets'][$key]);
        }
        $fields['audience']['companies'] = array_map('intval', $fields['audience']['companies']);
        if ($publish) {
            $audience = $fields['audience'];
            $valid = match ($audience['mode']) {
                'companies' => $audience['companies'] && Company::whereKey($audience['companies'])->count() === count($audience['companies']),
                'groups' => $audience['groups'] && Company::whereIn('plan', $audience['groups'])->distinct()->count('plan') === count($audience['groups']),
                default => true,
            };
            if (! $valid) {
                throw ValidationException::withMessages(['audience' => __('promotional-offers.audience_error')]);
            }
            if (isset($fields['usage_limit'], $fields['buyer_limit']) && $fields['buyer_limit'] > $fields['usage_limit']) {
                throw ValidationException::withMessages(['buyer_limit' => __('promotional-offers.limit_error')]);
            }
        }
        foreach (['starts_at', 'ends_at'] as $date) {
            $fields[$date] = isset($fields[$date]) ? \Illuminate\Support\Carbon::parse($fields[$date])->utc() : null;
        }

        return $fields;
    }

    private function row(PromotionalOffer $offer): array
    {
        return [
            'id' => $offer->id, 'name' => $offer->catalogText('name'), 'type' => $offer->type,
            'status' => $offer->status(), 'targets' => $offer->targets, 'rules' => $offer->rules,
            'starts_at' => $offer->starts_at?->toIso8601String(), 'ends_at' => $offer->ends_at?->toIso8601String(),
            'usage_count' => $offer->usage_count ?? 0, 'usage_limit' => $offer->usage_limit, 'revision' => $offer->revision,
        ];
    }

    private function product(Product $product): array
    {
        return [
            'id' => $product->id, 'name' => $product->catalogText('name'), 'sku' => $product->sku,
            'price' => $product->price, 'image' => $product->catalogueThumbnailUrl(),
            'minimum' => max(1, $product->minimum_order), 'maximum' => $product->stock_quantity ?? 1000000,
            'inStock' => $product->stock_quantity > 0, 'unit' => $product->unit,
        ];
    }
}
