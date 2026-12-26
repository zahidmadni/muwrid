<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Order;
use App\Services\BuyerOrderDetails;
use App\Services\BuyerOrderPricing;
use App\Services\WorkspaceService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request, BuyerOrderListingController $buyerListing)
    {
        if ($request->user()->hasRole(WorkspaceService::BUYER_PAGE_ROLES)) {
            return $buyerListing->index($request);
        }

        $query = $request->user()->company->orders()->with('user')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('q')) {
            $query->where('number', 'like', '%'.$request->string('q').'%');
        }

        return view('dashboard.orders', ['orders' => $query->paginate(12)->withQueryString()]);
    }

    public function store(Request $request, BuyerOrderPricing $pricing)
    {
        $data = $request->validate(['department' => 'required|string|max:100', 'delivery_address' => 'required|string|max:1000', 'notes' => 'nullable|string|max:2000', 'fingerprint' => 'nullable|regex:/^[a-f0-9]{64}$/D']);
        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return back()->with('error', __('Add products to your cart first.'));
        }

        $fingerprint = $data['fingerprint'] ?? null;
        unset($data['fingerprint']);
        $buyer = $request->user();
        $order = DB::transaction(function () use ($buyer, $data, $cart, $pricing, $fingerprint) {
            $lines = array_map(fn ($id, $quantity) => ['id' => (int) $id, 'quantity' => (int) $quantity], array_keys($cart), array_values($cart));
            $quote = $pricing->quote($lines, lock: true, buyer: $buyer);
            if ((array) $quote['errors'] !== []) {
                throw ValidationException::withMessages(['cart' => __('buyer-order-create.quote_changed')]);
            }
            $hasPromotion = collect($quote['lines'])->contains(fn ($line) => ! empty($line['promotion']['discount']));
            if (($fingerprint !== null || $hasPromotion) && ! hash_equals($quote['fingerprint'], $fingerprint ?? '')) {
                throw ValidationException::withMessages(['cart' => __('buyer-order-create.quote_changed')]);
            }
            $order = $buyer->company->orders()->create([
                ...$data, ...$quote['totals'], 'user_id' => $buyer->id,
                'number' => 'LW-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
            ]);
            $pricing->saveItems($order, $quote['lines'], $buyer);

            return $order;
        }, 3);
        $request->session()->forget('cart');

        return redirect()->route('orders.show', $order)->with('success', __('Order submitted for approval.'));
    }

    private function owned(Request $request, Order $order): void
    {
        abort_unless($order->company_id === $request->user()->company_id, 404);
    }

    public function show(Request $request, Order $order, BuyerOrderDetails $details)
    {
        $this->owned($request, $order);

        if ($request->user()->hasRole(WorkspaceService::BUYER_PAGE_ROLES)) {
            return response()->view('dashboard.buyer-order-details', [
                'order' => $order,
                'config' => $details->forOrder($order, $request->user()),
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('dashboard.order', ['order' => $order->load('items', 'user')]);
    }

    public function update(Request $request, Order $order)
    {
        $this->owned($request, $order);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        $changed = DB::transaction(function () use ($order, $data) {
            $changed = Order::whereKey($order->id)->where('status', 'pending')->update(['status' => $data['status']]);
            if ($changed) {
                app(\App\Services\ProcurementReminders::class)->closeOrder($order->fresh());
                AdminAction::record('order.status_updated', $order, 'Order '.$order->number.' changed from pending to '.$data['status'].'.', [
                    'before' => 'pending', 'after' => $data['status'],
                ]);
            }

            return $changed;
        }, 3);

        return back()->with($changed ? 'success' : 'error', $changed ? __('Order :status.', ['status' => __(ucfirst($data['status']))]) : __('This order has already been reviewed.'));
    }
}
