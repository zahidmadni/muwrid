<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\PickupWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VendorOrdersController extends Controller
{
    private const QUEUES = [
        'pending' => ['pending'],
        'preparing' => ['approved', 'processing'],
        'changes' => ['change_requested'],
        'ready' => ['ready_for_pickup'],
        'history' => ['warehouse_delivered', 'warehouse_received', 'delivered', 'rejected', 'cancelled'],
    ];

    public function index(Request $request)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);
        $queue = $request->query('queue', 'all');
        abort_unless(is_string($queue), 404);
        abort_unless($queue === 'all' || isset(self::QUEUES[$queue]), 404);
        $statuses = $this->statuses();
        if ($queue !== 'all') {
            $statuses = array_intersect_key($statuses, array_flip(self::QUEUES[$queue]));
        }
        $sorts = ['order' => 'orders.number', 'date' => 'orders.created_at', 'status' => 'orders.status', 'total' => 'items.vendor_amount'];
        $request->validate([
            'export' => ['sometimes', 'in:csv'],
            'sort' => ['sometimes', Rule::in(array_keys($sorts))],
            'direction' => ['sometimes', 'in:asc,desc'],
            'per_page' => ['sometimes', 'integer', 'in:10,25,50'],
            'q' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', Rule::in(array_keys($statuses))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $orders = Order::query()->fromSub(Order::vendorListing($vendor), 'orders')
            ->joinSub(OrderItem::vendorTotals($vendor), 'items', 'items.order_id', '=', 'orders.id')
            ->when($queue !== 'all', fn ($query) => $query->whereIn('status', self::QUEUES[$queue]))
            ->when($request->filled('from'), fn ($query) => $query->where('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->where('created_at', '<', $request->date('to')->addDay()));

        if ($request->filled('q')) {
            $like = '%'.$request->input('q').'%';
            $orders->where(fn ($query) => $query->where('number', 'like', $like)
                ->orWhereIn('orders.id', OrderItem::forVendor($vendor)->select('order_id')
                    ->where(fn ($item) => $item->where('name', 'like', $like)
                        ->orWhereHas('product', fn ($product) => $product->where('sku', 'like', $like)))));
        }

        $summary = (clone $orders)->selectRaw('status, COUNT(*) as quantity, SUM(vendor_amount) as amount, COUNT(*) - COUNT(vendor_amount) as uncosted')
            ->groupBy('status')->get()->toBase()->keyBy('status');
        $value = $summary->except(['rejected', 'cancelled'])->sum('amount');
        $uncosted = (int) $summary->except(['rejected', 'cancelled'])->sum('uncosted');
        $orders = $orders->select('orders.id', 'number', 'status', 'created_at', 'vendor_amount')
            ->with(['procurements' => fn ($tasks) => $tasks->where('vendor_id', $vendor->id)])
            ->with(['items' => fn ($items) => $items->forVendor($vendor)->with('product:id,sku')])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy($sorts[$request->query('sort', 'date')], $request->query('direction', 'desc'))
            ->orderByDesc('orders.id');

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($orders, $statuses, $vendor) {
                $stream = fopen('php://output', 'w');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, array_map(fn ($key) => __('order-workspace.'.$key), ['order', 'items', 'total', 'status', 'date']), ',', '"', '');
                foreach ($orders->withCount(['items' => fn ($items) => $items->forVendor($vendor)])->cursor() as $order) {
                    $number = preg_match('/^\s*[=+@-]/', $order->number) ? "'".$order->number : $order->number;
                    fputcsv($stream, [$number, $order->items_count, $order->vendor_amount === null ? '' : number_format($order->vendor_amount / 100, 2, '.', ''),
                        $statuses[$order->status] ?? '', $order->created_at->format('Y-m-d H:i')], ',', '"', '');
                }
                fclose($stream);
            }, 'orders-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $orders = $orders->paginate($request->integer('per_page', 10))->withQueryString();

        return view('vendor-orders', compact('queue', 'orders', 'summary', 'value', 'uncosted', 'statuses'));
    }

    public function show(Request $request, Order $order)
    {
        $vendor = $request->attributes->get('catalogueVendor');
        abort_unless($vendor, 403);
        $items = $order->items()->forVendor($vendor)->with(['product:id,sku,image_path,gallery_ids', 'product.galleryImages:id,product_id,path'])->get();
        abort_if($items->isEmpty(), 404);

        $task = $order->procurements()->where('vendor_id', $vendor->id)->with([
            'notices', 'pickups', 'order', 'changes' => fn ($changes) => $changes->latest('id'), 'changes.item:id,name', 'comments.author:id,name',
        ])->first();
        $pickups = $task?->pickups ?? collect();
        $canPrepare = PickupWorkflow::eligible($order, $task);
        $statuses = $this->statuses();
        $history = collect($order->fulfillmentTimeline())->prepend([
            'status' => 'placed',
            'at' => $order->created_at->toIso8601String(),
            'state' => $order->status === 'pending' ? 'current' : 'completed',
        ]);

        $details = $order->only('id', 'number', 'status', 'created_at');
        if ($task?->cancelled_at) {
            $details['status'] = 'cancelled';
        } elseif ($task?->changes->contains('status', 'pending')) {
            $details['status'] = 'change_requested';
        }
        $stage = $task?->fulfillment_status;
        if (in_array($stage, ['ready_for_pickup', 'delivered', 'received'], true) && $pickups->isNotEmpty()) {
            $ready = in_array($order->status, ['approved', 'processing'], true);
            $current = ['ready_for_pickup' => 'ready_for_pickup', 'delivered' => 'warehouse_delivered', 'received' => 'warehouse_received'][$stage];
            if ($ready) {
                $details['status'] = $current;
            }
            $history = $history->map(function ($step) use ($ready) {
                if ($ready && in_array($step['status'], ['approved', 'processing'], true)) {
                    $step['state'] = 'completed';
                }

                return $step;
            });
            $steps = [['status' => 'ready_for_pickup', 'at' => $pickups->sortByDesc('id')->first()->created_at->toIso8601String()]];
            if ($stage !== 'ready_for_pickup') {
                $steps[] = ['status' => 'warehouse_delivered', 'at' => $pickups->max('delivered_at')?->toIso8601String()];
            }
            if ($stage === 'received') {
                $steps[] = ['status' => 'warehouse_received', 'at' => \App\Models\ReceivingNote::where('procurement_id', $task->id)
                    ->where('status', 'completed')->max('completed_at')];
            }
            $steps = array_map(fn ($step) => $step + ['state' => $ready && $step['status'] === $current ? 'current' : 'completed'], $steps);
            $history->splice($history->search(fn ($step) => $step['status'] === 'shipped'), 0, $steps);
        }

        return response()->view('vendor-order-details', [
            'order' => $details,
            'items' => $items,
            'pickups' => $pickups,
            'canPrepare' => $canPrepare,
            'remaining' => PickupWorkflow::remaining($items, $pickups),
            'task' => $task,
            'statuses' => $statuses,
            'history' => $history,
            'total' => $items->contains('vendor_cost', null) ? null : $items->sum(fn ($item) => $item->vendorCostTotal()),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function statuses(): array
    {
        return __('order-workspace.statuses') + [
            'change_requested' => __('vendors.order_menu.changes'),
            'ready_for_pickup' => __('vendors.order_menu.ready'),
            'warehouse_delivered' => __('vendors.warehouse_delivered'),
            'warehouse_received' => __('vendors.warehouse_received'),
        ];
    }
}
