<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AdminOrderEditor;
use App\Services\AdminOrderImport;
use App\Services\BuyerOrderPricing;
use App\Services\BuyerPrices;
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
        $order->load('company', 'user', 'items', 'creator:id,name');
        if ($request->boolean('print')) {
            return view('admin.orders.print', compact('order'));
        }
        if (! $request->expectsJson()) {
            $sourcing = $order->procurements()->with([
                'vendor', 'pickups:id,procurement_id', 'changes' => fn ($changes) => $changes->latest('id'), 'changes.item:id,name,quantity',
                'changes.proposer:id,name', 'changes.reviewer:id,name', 'comments.author:id,name',
            ])->get();
            foreach ($sourcing as $task) {
                $task->setRelation('lines', $order->items()->forVendor($task->vendor)->with('product:id,sku')->orderBy('id')->get());
            }
            $vendorOptions = $sourcing->isEmpty() ? collect() : \App\Models\Vendor::eligibleForCatalogue()
                ->orderBy(app()->isLocale('ar') ? 'name_ar' : 'name_en')->get(['id', 'name_en', 'name_ar']);

            return view('admin.orders.show', compact('order', 'sourcing', 'vendorOptions'));
        }

        $products = Product::whereKey($order->items->pluck('product_id')->filter()->unique()->values()->all())
            ->with('galleryImages:id,product_id,path')->get(['id', 'sku', 'image_path', 'gallery_ids'])->keyBy('id');

        return response()->json($this->row($order) + ['origin' => $this->origin($order)] + [
            'subtotal' => $order->subtotal, 'tax' => $order->tax, 'notes' => $order->notes,
            'delivery_address' => $order->delivery_address, 'department' => $order->department,
            'receiver_name' => $order->receiver_name, 'receiver_mobile' => $order->receiver_mobile,
            'expected_delivery' => $order->required_delivery_date ? substr((string) $order->required_delivery_date, 0, 10) : null,
            'payment_type' => $order->payment_type, 'payment_method' => $order->payment_method, 'payment_within_days' => $order->payment_within_days,
            'delivery_charges' => (int) $order->delivery_charges,
            'edit' => $request->user()->can('admin.orders') ? app(AdminOrderEditor::class)->form($order) : null,
            'timeline' => $order->fulfillmentTimeline(),
            'history' => AdminAction::whereMorphedTo('subject', $order)->whereIn('action', ['order.status_updated', 'order.edited'])
                ->with('actor:id,name')->oldest('id')->get()
                ->map(fn (AdminAction $event) => [
                    'id' => $event->id, 'edits' => $event->action === 'order.edited' ? AdminOrderEditor::describe($event->changes ?? []) : null, 'from' => $event->changes['before'] ?? null, 'to' => $event->changes['after'] ?? null,
                    'at' => $event->created_at?->toIso8601String(), 'by' => $event->actor?->name,
                ])->values(),
            'items' => $order->items->map(function ($item) use ($products) {
                $product = $products->get($item->product_id);

                return ['id' => $item->id, 'name' => $item->name, 'quantity' => $item->quantity, 'price' => $item->price,
                    'warehouse_quantity' => (int) $item->warehouse_quantity, 'vendor_quantity' => $item->requestedQuantity(),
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

    /** Corrects an order's details and products before it ships. */
    public function edit(Request $request, Order $order, AdminOrderEditor $editor)
    {
        $data = $request->validate([
            'version' => 'required|string|size:64', 'check' => 'sometimes|boolean',
            'fields' => 'required|array', 'fields.*' => 'nullable|string|max:5000',
            'lines' => 'required|array|list|min:1|max:'.BuyerOrderPricing::MAX_LINES, 'lines.*' => 'required|array:id,sku,quantity,unit_price',
            'lines.*.id' => 'nullable|integer|min:1', 'lines.*.sku' => 'nullable|string|max:100',
            'lines.*.quantity' => 'nullable|string|max:20', 'lines.*.unit_price' => 'nullable|string|max:20',
        ]);
        $check = (bool) ($data['check'] ?? false);
        $result = $editor->save($order, $data, $request->user(), $check);
        if ($check) {
            return response()->json(['errors' => (object) $result['errors']]);
        }
        if ($result['errors'] !== []) {
            return response()->json(['message' => __('order-edit.fix_errors'), 'errors' => (object) $result['errors']], 422);
        }
        // The page reloads after saving, so its stock, vendor and delivery sections match; the toast shows there.
        $request->session()->flash('success', __($result['changed'] ? 'order-edit.saved' : 'order-edit.unchanged', ['number' => $order->number]));

        return response()->json(['changed' => $result['changed']]);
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

    /** Buyers across all companies, searchable by name, email or company, each with the company it orders for. */
    public function importBuyers(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'company_id' => 'nullable|integer|min:1']);
        $term = trim($data['q'] ?? '');

        return response()->json(User::query()->whereIn('users.id', $this->buyerIds())->whereNotNull('users.company_id')
            ->leftJoin('companies', 'companies.id', '=', 'users.company_id')
            ->when(isset($data['company_id']), fn ($users) => $users->where('users.company_id', $data['company_id']))
            ->when($term !== '', fn ($users) => $users->where(fn ($match) => $match->whereLike('users.name', '%'.$term.'%')
                ->orWhereLike('users.email', '%'.$term.'%')->orWhereLike('companies.name', '%'.$term.'%')))
            ->orderBy('users.name')->limit(20)
            ->get(['users.id', 'users.name', 'users.email', 'users.company_id', 'companies.name as company']));
    }

    /** Catalogue search for the SKU cell of the import grid. */
    public function importProducts(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100', 'buyer_id' => 'nullable|integer|min:1',
            'skus' => 'nullable|array|list|max:'.BuyerOrderPricing::MAX_LINES, 'skus.*' => 'required|string|max:100',
        ]);
        $term = trim($data['q'] ?? '');
        $products = Product::visibleToCustomers()
            ->when(isset($data['skus']), fn ($products) => $products->whereIn('sku', $data['skus']))
            ->when($term !== '', fn ($products) => $products->where(fn ($match) => $match
                ->whereLike('sku', '%'.$term.'%')->orWhereLike('name', '%'.$term.'%')))
            ->with('galleryImages:id,product_id,path')->orderBy('sku')->limit(isset($data['skus']) ? BuyerOrderPricing::MAX_LINES : 12)->get();
        // The chosen customer's Muwrid prices, so the form starts from what they would pay.
        app(BuyerPrices::class)->apply($products, isset($data['buyer_id']) ? User::find($data['buyer_id']) : null);

        return response()->json($products->map(fn (Product $product) => [
            'sku' => $product->sku, 'name' => $product->catalogText('name'), 'image' => $product->catalogueThumbnailUrl(),
            'price' => number_format($product->price / 100, 2, '.', ''), 'stock' => $product->stock_quantity,
            'vat' => (int) $product->vat_basis_points, 'minimum' => max(1, (int) $product->minimum_order),
        ]));
    }

    public function importReference()
    {
        return response()->json(['reference' => Order::generateReference()])->header('Cache-Control', 'private, no-store');
    }

    public function importTemplate()
    {
        return response()->download(AdminOrderImport::template(), 'orders-import-template.xlsx')->deleteFileAfterSend();
    }

    public function importPreview(Request $request, AdminOrderImport $importer)
    {
        $data = $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'max:4096']]);
        $rows = $importer->parse($data['file']->getRealPath());

        return response()->json(['rows' => $rows, 'errors' => (object) $importer->validate($rows)]);
    }

    public function importValidate(Request $request, AdminOrderImport $importer)
    {
        $rows = AdminOrderImport::normalise($this->importRows($request));
        $manual = $request->validate(['source' => 'nullable|in:import,manual']) === ['source' => 'manual'];

        return response()->json(['errors' => (object) $importer->validate($rows, $manual ? 'admin_manual' : 'admin_import')]);
    }

    public function import(Request $request, AdminOrderImport $importer)
    {
        $data = $request->validate([
            'company_id' => 'nullable|integer', 'buyer_id' => 'required|integer', 'source' => 'nullable|in:import,manual',
            'file_name' => 'nullable|string|max:255',
        ]);
        $manual = ($data['source'] ?? 'import') === 'manual';
        $rows = AdminOrderImport::normalise($this->importRows($request));
        // The company always comes from the buyer; a company_id sent with the request must agree with it.
        $buyer = User::whereKey($data['buyer_id'])->whereNotNull('company_id')->whereIn('id', $this->buyerIds())
            ->when(isset($data['company_id']), fn ($users) => $users->where('company_id', $data['company_id']))->first();
        if (! $buyer) {
            throw ValidationException::withMessages(['buyer_id' => __('order-import.invalid_buyer')]);
        }
        if ($manual && count(array_unique(array_map(fn ($row) => mb_strtolower($row['values']['order_reference']), $rows))) > 1) {
            throw ValidationException::withMessages(['rows' => __('order-create.single_order')]);
        }
        [$orders, $errors] = $importer->submit($rows, $buyer, $manual ? 'admin_manual' : 'admin_import', $data['file_name'] ?? null);
        if ($errors !== []) {
            return response()->json(['message' => __('order-import.still_invalid'), 'errors' => (object) $errors, 'invalid' => true], 422);
        }
        if ($manual) {
            return response()->json(['message' => __('order-create.created', ['number' => $orders[0]->number]), 'url' => route('admin.orders.show', $orders[0])]);
        }

        return response()->json(['message' => trans_choice('order-import.done', count($orders), ['count' => count($orders)])]);
    }

    private function importRows(Request $request): array
    {
        return $request->validate([
            'rows' => 'required|array|list|min:1|max:'.AdminOrderImport::MAX_ROWS,
            'rows.*' => 'required|array',
            'rows.*.values' => 'required|array',
        ])['rows'];
    }

    /** Users holding the Buyer role in their own company (roles are team-scoped, so the admin's team must not apply). */
    private function buyerIds(): \Illuminate\Database\Query\Builder
    {
        return DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('users', 'users.id', '=', 'model_has_roles.model_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())->where('roles.name', 'Buyer')
            ->whereColumn('model_has_roles.company_id', 'users.company_id')->select('model_has_roles.model_id');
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
            $query->where(fn ($matches) => $matches->whereLike('number', $term)->orWhereLike('reference', $term)
                ->orWhereHas('user', fn ($buyer) => $buyer->whereLike('name', $term))
                ->orWhereHas('company', fn ($company) => $company->whereLike('name', $term)));
        }
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (isset($filters['date_from'])) {
            // Dates are picked as days in the business time zone; created_at is stored in UTC.
            $query->where('created_at', '>=', CarbonImmutable::parse($filters['date_from'])->startOfDay());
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

    /** How an order came in: by the buyer, or created / imported by an admin, with who and from which file. */
    private function origin(Order $order): array
    {
        return [
            'source' => $order->source ?: 'buyer',
            'by' => $order->creator?->name,
            'file' => $order->import_file,
            'batch' => $order->import_batch,
            'activity' => auth()->user()?->can('admin.orders') && $order->source
                ? route('admin.orders.activity', $order->import_batch ? ['batch' => $order->import_batch] : ['q' => $order->number]) : null,
        ];
    }

    /** Admin activity log for orders: imports, manual creation, edits and every status change, newest first. */
    public function activity(Request $request)
    {
        $filters = $request->validate([
            'type' => 'nullable|in:imported,created,edited,status',
            'batch' => 'nullable|uuid',
            'q' => 'nullable|string|max:100',
        ]);
        $actions = ['imported' => ['order.imported'], 'created' => ['order.created'], 'edited' => ['order.edited'], 'status' => ['order.status_updated']];
        $entries = AdminAction::query()->where('subject_type', (new Order)->getMorphClass())
            ->when(isset($filters['type']), fn ($query) => $query->whereIn('action', $actions[$filters['type']]))
            ->when(isset($filters['batch']), fn ($query) => $query->whereIn('subject_id', Order::where('import_batch', $filters['batch'])->select('id')))
            ->when(isset($filters['q']), fn ($query) => $query->whereIn('subject_id', Order::where(fn ($orders) => $orders
                ->whereLike('number', '%'.$filters['q'].'%')->orWhereLike('reference', '%'.$filters['q'].'%'))->select('id')))
            ->with(['actor:id,name', 'subject:id,number,reference,source,import_file,import_batch'])
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.orders.activity', compact('entries', 'filters'));
    }

    private function row(Order $order): array
    {
        return [
            'id' => $order->id, 'number' => $order->number, 'reference' => $order->reference, 'company' => $order->company?->name,
            'buyer' => $order->user?->name, 'item_count' => $order->items_count ?? $order->items->count(),
            'total' => (int) $order->total, 'status' => $order->status, 'next_statuses' => self::allowed($order->nextStatuses()),
            'created_at' => $order->created_at?->toIso8601String(), 'url' => route('admin.orders.show', $order),
        ];
    }

    /** Delivery staff (orders.deliver without admin.orders) may only ship and deliver; read-only staff change nothing. */
    private static function allowed(array $statuses): array
    {
        $user = auth()->user();
        if ($user?->can('admin.orders')) {
            return $statuses;
        }

        return $user?->can('orders.deliver') ? array_values(array_intersect($statuses, ['shipped', 'delivered'])) : [];
    }

    private function transition(array $ids, string $status): void
    {
        abort_unless(in_array($status, self::allowed(array_keys(Order::TRANSITIONS)), true), 403);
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
