<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BuyerOrderListingController extends Controller
{
    private const PAGE_SIZES = [10, 25, 50];

    private const SORTS = [
        'number' => 'orders.number',
        'buyer' => 'buyers.name',
        'department' => 'orders.department',
        'date' => 'orders.created_at',
        'amount' => 'orders.total',
        'status' => 'orders.status',
    ];

    public function index(Request $request)
    {
        $statuses = array_keys(Order::TRANSITIONS);
        $labels = __('buyer-orders');
        $validator = validator($request->query(), [
            'q' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'payment' => 'nullable|in:unrecorded',
            'status' => ['nullable', Rule::in([...$statuses, 'closed'])],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'direction' => 'nullable|in:asc,desc',
            'per_page' => ['nullable', 'integer', Rule::in(self::PAGE_SIZES)],
            'page' => 'nullable|integer|min:1|max:1000000',
            'export' => 'nullable|in:csv',
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['filters' => $labels['invalid_filters']]);
            }

            return redirect()->route('orders')->with('error', $labels['invalid_filters']);
        }
        $filters = array_filter($validator->validated(), static fn ($value) => $value !== null);
        if (isset($filters['from'], $filters['to']) && $filters['to'] < $filters['from']) {
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['to' => $labels['invalid_range']]);
            }

            return redirect()->route('orders')->with('error', $labels['invalid_range']);
        }

        $workspace = Order::query()->where('orders.company_id', $request->user()->company_id);
        $matching = (clone $workspace)
            ->when(isset($filters['q']), fn (Builder $query) => $query->whereRaw(
                "orders.number LIKE ? ESCAPE '!'",
                ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%'],
            ))
            ->when(isset($filters['department']), fn (Builder $query) => $query->where('orders.department', $filters['department']))
            ->when(isset($filters['from']), fn (Builder $query) => $query->where('orders.created_at', '>=', $filters['from'].' 00:00:00'))
            ->when(isset($filters['to']), fn (Builder $query) => $query->where('orders.created_at', '<', Carbon::parse($filters['to'])->addDay()->toDateString().' 00:00:00'));

        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $status = $filters['status'] ?? '';
        $orders = (clone $matching)
            ->when($status === 'closed', fn (Builder $query) => $query->whereIn('orders.status', ['cancelled', 'rejected']))
            ->when($status !== '' && $status !== 'closed', fn (Builder $query) => $query->where('orders.status', $status))
            ->leftJoin('users as buyers', 'buyers.id', '=', 'orders.user_id')
            ->select('orders.id', 'orders.number', 'orders.created_at', 'orders.department', 'orders.total', 'orders.status', 'buyers.name as buyer_name')
            ->orderBy(self::SORTS[$sort], $direction)
            ->orderBy('orders.id', $direction);

        if (($filters['export'] ?? null) === 'csv') {
            return $this->export($orders, $labels);
        }

        $summary = (clone $matching)->selectRaw('status, COUNT(*) AS order_count, SUM(total) AS order_value')
            ->groupBy('status')->get()->mapWithKeys(fn (Order $order) => [
                $order->status => ['count' => (int) $order->order_count, 'amount' => (int) $order->order_value],
            ]);
        $summary['all'] = ['count' => $summary->sum('count'), 'amount' => $summary->sum('amount')];

        $perPage = (int) ($filters['per_page'] ?? self::PAGE_SIZES[0]);
        $page = (int) ($filters['page'] ?? 1);
        $results = $orders->paginate($perPage, page: $page);
        if ($page > $results->lastPage()) {
            $results = $orders->paginate($perPage, page: $results->lastPage());
        }

        $payload = [
            'summary' => $summary,
            'orders' => $results->getCollection()->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'buyer' => $order->buyer_name,
                'department' => $order->department,
                'date' => $order->created_at->format('Y-m-d'),
                'amount' => (int) $order->total,
                'status' => $order->status,
                'details_url' => route('orders.show', $order),
            ]),
            'pagination' => [
                'page' => $results->currentPage(), 'per_page' => $perPage, 'last_page' => $results->lastPage(),
                'total' => $results->total(), 'from' => $results->firstItem(), 'to' => $results->lastItem(),
            ],
            'filters' => array_replace([
                'q' => '', 'department' => '', 'from' => '', 'to' => '', 'payment' => '',
                'status' => '', 'sort' => 'date', 'direction' => 'desc',
            ], Arr::except($filters, ['page', 'per_page', 'export'])),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload)->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept');
        }

        return response()->view('dashboard.buyer-orders', [
            'config' => [
                'initial' => $payload,
                'labels' => $labels,
                'statuses' => $statuses,
                'departments' => $workspace->whereNotNull('department')->where('department', '<>', '')
                    ->distinct()->orderBy('department')->pluck('department'),
                'pageSizes' => self::PAGE_SIZES,
                'url' => route('orders'),
                'newOrderUrl' => $request->user()->can('place orders') && $request->user()->can('browse marketplace')
                    ? route('buyer.orders.create')
                    : null,
                'currency' => asset('images/saudi-riyal.svg'),
                'locale' => app()->isLocale('ar') ? 'ar-SA' : 'en-SA',
            ],
        ])->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept');
    }

    private function export(Builder $orders, array $labels)
    {
        return response()->streamDownload(function () use ($orders, $labels) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                $labels['number'], $labels['buyer'], $labels['department'], $labels['date'],
                $labels['amount_sar'], $labels['payment'], $labels['status'],
            ], escape: '');

            foreach ($orders->cursor() as $order) {
                fputcsv($stream, [
                    $this->safeCsvCell($order->number), $this->safeCsvCell($order->buyer_name),
                    $this->safeCsvCell($order->department), $order->created_at->format('Y-m-d'),
                    number_format($order->total / 100, 2, '.', ''), $labels['unrecorded'],
                    $labels['statuses'][$order->status] ?? $labels['unknown_status'],
                ], escape: '');
            }

            fclose($stream);
        }, 'orders-'.now()->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function safeCsvCell(?string $value): string
    {
        $value ??= '';

        return preg_match('/^(?:\s*[=+@\-]|[\t\r\n])/u', $value) ? "'".$value : $value;
    }
}
