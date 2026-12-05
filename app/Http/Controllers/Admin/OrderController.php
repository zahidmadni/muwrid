<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const STATUSES = ['pending', 'approved', 'processing', 'shipped', 'delivered', 'rejected', 'cancelled', 'backorder', 'on_hold'];

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        if (! $request->expectsJson()) {
            $companies = Company::orderBy('name')->get(['id', 'name']);

            return view('admin.orders.index', compact('companies', 'filters'));
        }

        $query = $this->filtered($filters);
        $breakdown = (clone $query)->selectRaw('status, COUNT(*) AS quantity, SUM(total) AS value')->groupBy('status')->get();
        $counts = $breakdown->pluck('quantity', 'status');
        $orders = $this->withStatus($query, $filters)->with(['company:id,name', 'user:id,name'])->withCount('items')
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10)->through(fn (Order $order) => $this->row($order));

        return response()->json([...$orders->toArray(), 'counts' => $counts, 'summary' => [
            'total' => (int) $breakdown->sum('quantity'), 'value' => (int) $breakdown->sum('value'),
        ]]);
    }

    public function show(Request $request, Order $order)
    {
        $order->load('company', 'user', 'items');
        if ($request->boolean('print')) {
            return view('admin.orders.print', compact('order'));
        }
        if (! $request->expectsJson()) {
            return view('admin.orders.show', compact('order'));
        }

        $products = Product::whereKey($order->items->pluck('product_id')->filter()->unique()->values()->all())
            ->with('galleryImages:id,product_id,path')->get(['id', 'sku', 'image_path', 'gallery_ids'])->keyBy('id');

        return response()->json($this->row($order) + [
            'subtotal' => $order->subtotal, 'tax' => $order->tax, 'notes' => $order->notes,
            'delivery_address' => $order->delivery_address, 'department' => $order->department,
            'timeline' => $this->timeline($order),
            'items' => $order->items->map(function ($item) use ($products) {
                $product = $products->get($item->product_id);

                return ['id' => $item->id, 'name' => $item->name, 'quantity' => $item->quantity, 'price' => $item->price,
                    'total' => $item->lineTotal(), 'sku' => $product?->sku, 'image' => $product?->catalogueThumbnailUrl()];
            }),
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::TRANSITIONS))]]);
        $this->transition([$order->id], $data['status']);

        return $request->expectsJson() ? response()->noContent() : back()->with('success', __('Order status updated.'));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::TRANSITIONS))],
            'ids' => 'required|array|list|min:1|max:100', 'ids.*' => 'required|integer|distinct|min:1',
        ]);
        $this->transition($data['ids'], $data['status']);

        return response()->noContent();
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $selection = $request->validate(['ids' => 'sometimes|array|list|min:1|max:500', 'ids.*' => 'required|integer|distinct|min:1']);
        $query = isset($selection['ids'])
            ? Order::whereKey($selection['ids'])
            : $this->withStatus($this->filtered($filters), $filters);
        $query->with(['company:id,name', 'user:id,name'])->withCount('items');

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                __('dashboard.order'), __('dashboard.company'), __('dashboard.placed_by'), __('order-workspace.items'),
                __('dashboard.total'), __('dashboard.status'), __('dashboard.date'),
            ], escape: '');
            foreach ($query->lazyById(250) as $order) {
                fputcsv($output, array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value)
                    ? "'".$value : $value, [
                        $order->number, $order->company?->name, $order->user?->name, $order->items_count,
                        number_format($order->total / 100, 2, '.', ''), $order->status, $order->created_at?->toIso8601String(),
                    ]), escape: '');
            }
            fclose($output);
        }, 'orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function timeline(Order $order): array
    {
        $milestones = ['approved', 'processing', 'shipped', 'delivered'];
        $events = AdminAction::whereMorphedTo('subject', $order)->where('action', 'order.status_updated')->oldest('id')->get();
        $timestamps = [];
        $evidence = [$order->status];
        foreach ($events as $event) {
            $before = $event->changes['before'] ?? null;
            $after = $event->changes['after'] ?? null;
            if ($before !== null) {
                $evidence[] = $before;
            }
            if ($after !== null) {
                $evidence[] = $after;
                $timestamps[$after] = $event->created_at?->toIso8601String();
            }
        }

        $lastReached = -1;
        foreach ($milestones as $position => $status) {
            if (in_array($status, $evidence, true)) {
                $lastReached = $position;
            }
        }
        $endedEarly = in_array($order->status, ['cancelled', 'rejected'], true);
        $exceptional = array_values(array_intersect($evidence, ['backorder', 'on_hold', 'rejected', 'cancelled']));
        $future = array_slice($milestones, $lastReached + 1);
        $statuses = [...array_slice($milestones, 0, $lastReached + 1), ...array_unique($exceptional), ...$future];

        return array_map(fn ($status) => [
            'status' => $status,
            'at' => $timestamps[$status] ?? null,
            'state' => match (true) {
                $status === $order->status => 'current',
                ! in_array($status, $future, true) => 'completed',
                $endedEarly => 'skipped',
                default => 'upcoming',
            },
        ], $statuses);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:160', 'company_id' => 'nullable|integer|min:1',
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'amount_min' => 'nullable|numeric|min:0|max:99999999|decimal:0,2',
            'amount_max' => 'nullable|numeric|min:0|max:99999999|decimal:0,2',
            'sort' => 'nullable|in:number,total,status,created_at', 'direction' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|in:10,25,50,100',
        ]);
    }

    private function filtered(array $filters): Builder
    {
        $query = Order::query();
        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($matches) => $matches->whereLike('number', $term)
                ->orWhereHas('user', fn ($buyer) => $buyer->whereLike('name', $term))
                ->orWhereHas('company', fn ($company) => $company->whereLike('name', $term)));
        }
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (isset($filters['date_to'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filters['date_to'])->addDay()->startOfDay());
        }
        foreach (['amount_min' => '>=', 'amount_max' => '<='] as $field => $operator) {
            if (isset($filters[$field])) {
                [$whole, $decimal] = array_pad(explode('.', (string) $filters[$field], 2), 2, '');
                $query->where('total', $operator, (int) $whole * 100 + (int) str_pad($decimal, 2, '0'));
            }
        }

        return $query;
    }

    private function withStatus(Builder $query, array $filters): Builder
    {
        return $query->when(isset($filters['status']), fn ($orders) => $orders->where('status', $filters['status']));
    }

    private function row(Order $order): array
    {
        return [
            'id' => $order->id, 'number' => $order->number, 'company' => $order->company?->name,
            'buyer' => $order->user?->name, 'item_count' => $order->items_count ?? $order->items->count(),
            'total' => (int) $order->total, 'status' => $order->status, 'next_statuses' => $order->nextStatuses(),
            'created_at' => $order->created_at?->toIso8601String(), 'url' => route('admin.orders.show', $order),
        ];
    }

    private function transition(array $ids, string $status): void
    {
        DB::transaction(function () use ($ids, $status) {
            $orders = Order::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($orders->count() !== count($ids) || $orders->contains(fn (Order $order) => ! in_array($status, $order->nextStatuses(), true))) {
                throw ValidationException::withMessages(['status' => __('This status transition is no longer available. Refresh the order and try again.')]);
            }
            foreach ($orders as $order) {
                $before = $order->status;
                $order->update(['status' => $status]);
                AdminAction::record('order.status_updated', $order, 'Order '.$order->number.' changed from '.$before.' to '.$status.'.', ['before' => $before, 'after' => $status]);
            }
        }, 3);
    }
}
