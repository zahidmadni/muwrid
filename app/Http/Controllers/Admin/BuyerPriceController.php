<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BuyerList;
use App\Services\BuyerPrices;
use App\Services\ProductCatalogue\ProductInput;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** A buyer's My List as staff see it, where they set the prices only that buyer pays. */
final class BuyerPriceController extends Controller
{
    /** Labels shared with the admin product listing, so both read the same. */
    private const LISTING_LABELS = [
        'all_products', 'search', 'clear_all', 'results', 'rows_per_page', 'previous', 'next', 'product', 'identifiers',
        'category', 'vendor', 'brand', 'price', 'cost', 'stock', 'table', 'grid', 'search_options', 'no_options', 'no_results', 'empty_hint', 'unknown_stock',
        'selected', 'select_page', 'select_matching', 'clear_selection',
    ];

    public function __construct(private readonly BuyerList $list, private readonly BuyerPrices $prices) {}

    public function index(Request $request, int $buyer)
    {
        $user = $this->buyer($buyer);
        $showCost = $request->user()->can('catalogue.vendor-cost');

        return response()->view('admin.users.buyer-prices', ['buyer' => $user, 'config' => [
            'rows' => $this->list->priceRows($user, $showCost),
            'buyer' => ['name' => $user->name, 'url' => route('admin.buyers.show', $user)],
            'copy' => Arr::only(__('catalogue-workspace'), self::LISTING_LABELS),
            'labels' => __('buyer-prices') + [
                'title' => __('my-list.title'), 'added_on' => __('my-list.added_on'),
                'session_expired' => __('catalog.session_expired'), 'forbidden' => __('catalog.forbidden'), 'close' => __('catalog.close'), 'request_error' => __('catalog.request_error'),
            ],
            'canEdit' => $this->manageable($request, $user) && $request->user()->can('catalogue.selling-price'),
            'showCost' => $showCost,
            'rules' => array_values($showCost ? BuyerPrices::RULES : array_diff(BuyerPrices::RULES, ['cost_percent'])),
            'lowStock' => config('product_catalogue.low_stock', 10),
            'url' => route('admin.buyers.my-list', $user),
            'csrf' => csrf_token(),
            'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
        ]])->header('Cache-Control', 'private, no-store');
    }

    /** An empty price returns the buyer to the normal price. */
    public function update(Request $request, int $buyer, int $product)
    {
        $user = $this->buyer($buyer);
        abort_unless($this->manageable($request, $user), 403);
        abort_unless($this->list->priceable($user, $product), 404);
        $price = $request->validate(
            ['price' => ['present', 'nullable', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/', 'numeric', 'gt:0']],
            ['price.*' => __('buyer-prices.invalid')],
        )['price'];
        $price = $price === null ? null : ProductInput::cents($price);
        $changed = $this->prices->change($user, $product, $price, $request->user()->can('catalogue.vendor-cost'));

        return response()->json(['agreed' => $price, 'changed' => $changed])->header('Cache-Control', 'private, no-store');
    }

    /** One rule for many products, or a return to their normal prices. A preview counts them without saving. */
    public function bulk(Request $request, int $buyer)
    {
        $user = $this->buyer($buyer);
        abort_unless($this->manageable($request, $user), 403);
        $showCost = $request->user()->can('catalogue.vendor-cost');
        $rules = $showCost ? BuyerPrices::RULES : array_diff(BuyerPrices::RULES, ['cost_percent']);
        $input = $request->validate([
            'ids' => ['required', 'array', 'max:5000'],
            'ids.*' => ['integer'],
            'rule' => ['required', Rule::in([...$rules, 'revert'])],
            'value' => ['exclude_if:rule,revert', 'required', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/', 'numeric',
                $request->input('rule') === 'cost_percent' ? 'gte:0' : 'gt:0',
                match ($request->input('rule')) {
                    'percent_off' => 'lt:100',
                    'percent_on', 'cost_percent' => 'max:1000',
                    default => 'max:999999.99',
                }],
            'preview' => ['boolean'],
        ], ['value.*' => __('buyer-prices.bulk_invalid')]);
        $ids = $this->list->priceableIds($user, $input['ids']);
        $result = $this->prices->changeMany($user, $ids, $input['rule'], ProductInput::cents($input['value'] ?? 0), $request->boolean('preview'));
        // The buyer removed these, or they were hidden, after staff opened the page.
        foreach (array_diff(array_unique($input['ids']), $ids) as $id) {
            $result['skipped'][] = ['id' => (int) $id, 'reason' => 'unavailable'];
        }

        return response()->json(['changed' => (object) $result['changed']] + $result)->header('Cache-Control', 'private, no-store');
    }

    private function buyer(int $id): User
    {
        return User::whereNotNull('company_id')->whereDoesntHave('vendor')->whereDoesntHave('vendorMembership')->findOrFail($id);
    }

    /** The same accounts staff may edit on the customer page. */
    private function manageable(Request $request, User $buyer): bool
    {
        return $buyer->id !== $request->user()->id && ! $buyer->canAccessPlatform();
    }
}
