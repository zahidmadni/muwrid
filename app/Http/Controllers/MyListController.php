<?php

namespace App\Http\Controllers;

use App\Services\BuyerList;
use App\Services\BuyerMarketplace;
use App\Services\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class MyListController extends Controller
{
    /** Labels shared with the admin product listing, so both read the same. */
    private const LISTING_LABELS = [
        'all_products', 'search', 'clear_all', 'results', 'rows_per_page', 'previous', 'next', 'product', 'identifiers',
        'category', 'brand', 'price', 'availability', 'actions', 'table', 'grid', 'search_options', 'no_options',
        'no_results', 'empty_hint', 'selected', 'select_page', 'clear_selection',
    ];

    public function __construct(private readonly BuyerList $list) {}

    public function index(Request $request, BuyerMarketplace $marketplace)
    {
        $this->authorizeBuyer($request);

        return response()->view('dashboard.buyer-marketplace', ['config' => $marketplace->pageConfig($request) + [
            'myList' => $this->list->config($request->user()),
            'listPage' => [
                'rows' => $this->list->rows($request->user()),
                'copy' => Arr::only(__('catalogue-workspace'), self::LISTING_LABELS),
            ],
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function add(Request $request, int $product)
    {
        $this->authorizeBuyer($request);
        $this->list->add($request->user(), $product);

        return response()->json(['listed' => true])->header('Cache-Control', 'private, no-store');
    }

    public function remove(Request $request)
    {
        $this->authorizeBuyer($request);
        $data = $request->validate([
            'ids' => 'required|array|list|min:1|max:'.BuyerList::LIMIT,
            'ids.*' => 'required|integer|min:1',
        ]);
        $this->list->remove($request->user(), $data['ids']);

        return response()->json(['listed' => false])->header('Cache-Control', 'private, no-store');
    }

    private function authorizeBuyer(Request $request): void
    {
        abort_unless($request->user()->hasRole(WorkspaceService::BUYER_PAGE_ROLES), 404);
    }
}
