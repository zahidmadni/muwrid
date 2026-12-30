<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PickupTask;
use App\Models\Procurement;
use App\Models\ProcurementChange;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Notifications\ProcurementUpdate;
use App\Services\ProductCatalogue\CatalogueTotals;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Lets operations staff correct an order until it ships. Delivery, payment, notes and prices stay open the whole
 * time; which products and how many can only change until goods have started moving for the order.
 */
final class AdminOrderEditor
{
    /** Statuses where an order can no longer be edited. */
    public const CLOSED = ['shipped', 'delivered', 'rejected', 'cancelled'];

    private const ORDER_COLUMNS = ['reference', 'warehouse_id', 'receiver_name', 'receiver_mobile', 'delivery_address', 'required_delivery_date',
        'payment_type', 'payment_method', 'payment_within_days', 'delivery_charges', 'cod_amount', 'notes'];

    public function __construct(private readonly AdminOrderImport $fields, private readonly StockRouting $stock, private readonly ProcurementReminders $procurement,
        private readonly ProcurementActions $sourcing) {}

    public static function editable(Order $order): bool
    {
        return ! in_array($order->status, self::CLOSED, true);
    }

    /** Picking, packing or a vendor handing goods over fixes the products and quantities. */
    public static function itemsLocked(Order $order): bool
    {
        return $order->pickingTasks()->where('status', '!=', 'cancelled')->exists()
            || $order->packing()->exists()
            || $order->procurements()->where(fn ($tasks) => $tasks->whereNotNull('fulfillment_status')->orWhereHas('pickups'))->exists()
            || StockReservation::where('status', 'consumed')->whereIn('order_item_id', $order->items()->select('id'))->exists();
    }

    /** Everything the edit popup needs, or null when the order is closed. */
    public function form(Order $order): ?array
    {
        if (! self::editable($order)) {
            return null;
        }
        $items = $order->items()->with('product.galleryImages:id,product_id,path')->orderBy('id')->get();
        $warehouses = Warehouse::where('active', true)->when($order->warehouse_id, fn ($all) => $all->orWhere('id', $order->warehouse_id))->orderBy('name')->get(['id', 'code', 'name']);
        $sar = fn (?int $amount) => number_format((int) $amount / 100, 2, '.', '');

        return [
            'version' => $this->version($order, $items), 'items_locked' => self::itemsLocked($order),
            'buyer' => ['id' => $order->user_id, 'name' => $order->user?->name, 'company' => $order->company?->name],
            'order_date' => $this->orderDate($order), 'subtotal' => (int) $order->subtotal, 'tax' => (int) $order->tax, 'total' => (int) $order->total,
            'warehouses' => $warehouses->map->only('code', 'name')->values(),
            'fields' => [
                'reference' => (string) $order->reference,
                'warehouse_code' => (string) $warehouses->firstWhere('id', $order->warehouse_id)?->code,
                'expected_delivery_date' => substr((string) $order->required_delivery_date, 0, 10),
                'receiver_name' => (string) $order->receiver_name, 'receiver_mobile' => (string) $order->receiver_mobile,
                'delivery_address' => (string) $order->delivery_address, 'notes' => (string) $order->notes,
                'payment_type' => (string) $order->payment_type, 'payment_method' => (string) $order->payment_method,
                'payment_within_days' => (string) $order->payment_within_days,
                'delivery_charges' => $order->delivery_charges ? $sar($order->delivery_charges) : '',
                'cod_amount' => $order->cod_amount ? $sar($order->cod_amount) : '',
            ],
            'lines' => $items->map(fn (OrderItem $item) => [
                'id' => $item->id, 'sku' => (string) $item->product?->sku, 'name' => $item->name, 'image' => $item->product?->catalogueThumbnailUrl(),
                'stock' => $item->product?->stock_quantity, 'minimum' => max(1, (int) $item->product?->minimum_order),
                'vat' => (int) ($item->product?->vat_basis_points ?? 1500), 'quantity' => (string) $item->quantity,
                'price' => $sar($item->price), 'discount' => (int) $item->discount_total,
            ])->values(),
        ];
    }

    /**
     * Checks the whole form and saves it. Errors come back per line and column like the create popup's
     * (order details on line 0) and nothing is saved unless there are none.
     *
     * @param  array{version: string, fields: array<string, ?string>, lines: list<array{id?: ?int, sku?: ?string, quantity: ?string, unit_price: ?string}>}  $input
     * @return array{changed: bool, errors: array<int, array<string, string>>}
     */
    public function save(Order $order, array $input, User $admin, bool $checkOnly = false): array
    {
        return DB::transaction(function () use ($order, $input, $admin, $checkOnly) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (! self::editable($order)) {
                throw ValidationException::withMessages(['order' => __('order-edit.closed')]);
            }
            $items = $order->items()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if (! hash_equals($this->version($order, $items), $input['version'])) {
                throw ValidationException::withMessages(['order' => __('order-edit.outdated')]);
            }

            $values = array_map(fn ($value) => trim((string) $value), $input['fields']);
            $current = $order->warehouse_id ? Warehouse::find($order->warehouse_id) : null;
            [$data, $amounts, $errors] = $this->fields->check(['order_date' => $this->orderDate($order)] + $values, $input['lines'], $current);
            unset($data['ordered_on']);
            $data['reference'] = ($values['reference'] ?? '') ?: null;
            if ($message = $this->referenceError($order, $data['reference'])) {
                $errors[0]['order_reference'] = $message;
            }

            $locked = self::itemsLocked($order);
            $skus = collect($input['lines'])->whereNull('id')->pluck('sku')->map(fn ($sku) => mb_strtolower(trim((string) $sku)))->filter()->all();
            $products = Product::where(fn ($query) => $query->whereKey($items->pluck('product_id')->filter()->all())
                ->when($skus, fn ($query) => $query->orWhereIn(DB::raw('LOWER(sku)'), $skus)))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sellable = Product::visibleToCustomers()->whereKey($products->modelKeys())->pluck('id')->flip();
            $lines = $this->lines($input['lines'], $amounts, $items, $products, $sellable, $locked, $errors);
            $removed = $items->except(collect($lines)->pluck('item.id')->filter()->all());
            $resized = collect($lines)->filter(fn ($line) => $line['item'] && $line['quantity'] !== (int) $line['item']->quantity);
            $added = collect($lines)->whereNull('item');
            if ($locked && ($removed->isNotEmpty() || $resized->isNotEmpty() || $added->isNotEmpty())) {
                throw ValidationException::withMessages(['order' => __('order-edit.items_locked')]);
            }
            if ($errors !== []) {
                ksort($errors);

                return ['changed' => false, 'errors' => $errors];
            }

            $repriced = collect($lines)->filter(fn ($line) => $line['item'] && $line['price'] !== (int) $line['item']->price);
            $data += $this->totals($order, $lines, $data['delivery_charges'], $removed->isNotEmpty() || $added->isNotEmpty() || $resized->isNotEmpty() || $repriced->isNotEmpty());
            if ($data['total'] > 4294967295) {
                throw ValidationException::withMessages(['order' => __('order-edit.total_limit')]);
            }
            $changes = $this->changes($order, $data, $removed, $added, $resized, $repriced);
            if ($checkOnly || $changes === []) {
                return ['changed' => false, 'errors' => []];
            }

            $order->update($data);
            $this->applyLines($order, $removed, $added, $resized, $repriced, $products, $admin);
            if (isset($changes['fields']['delivery_address'])) {
                $this->redirectDeliveries($order);
            }
            AdminAction::record('order.edited', $order, 'Order '.$order->number.' edited.', $changes);

            return ['changed' => true, 'errors' => []];
        }, 3);
    }

    /** @return list<string> One plain sentence per change, for the order page and the activity log. */
    public static function describe(array $changes): array
    {
        $sar = fn ($amount) => __('order-edit.log.money', ['amount' => number_format((int) $amount / 100, 2)]);
        $lines = [];
        foreach ($changes['added'] ?? [] as $line) {
            $lines[] = __('order-edit.log.added', ['name' => $line['name'], 'count' => $line['quantity']]);
        }
        foreach ($changes['removed'] ?? [] as $line) {
            $lines[] = __('order-edit.log.removed', ['name' => $line['name'], 'count' => $line['quantity']]);
        }
        foreach ($changes['quantities'] ?? [] as $line) {
            $lines[] = __('order-edit.log.quantity', ['name' => $line['name'], 'from' => $line['before'], 'to' => $line['after']]);
        }
        foreach ($changes['prices'] ?? [] as $line) {
            $lines[] = __('order-edit.log.price', ['name' => $line['name'], 'from' => $sar($line['before']), 'to' => $sar($line['after'])]);
        }
        foreach ($changes['fields'] ?? [] as $field => $change) {
            $show = fn ($value) => match (true) {
                $value === null || $value === '' => '—',
                in_array($field, ['delivery_charges', 'cod_amount', 'total'], true) => $sar($value),
                in_array($field, ['payment_type', 'payment_method'], true) => __('order-create.'.$value),
                default => \Illuminate\Support\Str::limit((string) $value, 80),
            };
            $lines[] = __('order-edit.log.field', ['field' => __('order-edit.log.fields.'.$field), 'from' => $show($change['before']), 'to' => $show($change['after'])]);
        }

        return $lines;
    }

    /** A buyer's discount follows the quantity, so each unit keeps the same reduction. */
    private static function discount(OrderItem $item, int $quantity, int $price): int
    {
        $old = max(1, (int) $item->quantity);

        return min($price * $quantity, intdiv(2 * (int) $item->discount_total * $quantity + $old, 2 * $old));
    }

    private function orderDate(Order $order): string
    {
        return $order->ordered_on ? substr((string) $order->ordered_on, 0, 10) : $order->created_at->toDateString();
    }

    /** Changes whenever anything the popup shows was changed by someone else. */
    private function version(Order $order, Collection $items): string
    {
        return hash('sha256', json_encode([
            array_map(fn ($value) => (string) $value, $order->only([...self::ORDER_COLUMNS, 'subtotal', 'tax', 'total'])),
            $items->sortBy('id')->map(fn (OrderItem $item) => array_map('intval', [$item->id, $item->quantity, $item->price, $item->discount_total]))->values()->all(),
        ], JSON_THROW_ON_ERROR));
    }

    private function referenceError(Order $order, ?string $reference): ?string
    {
        return match (true) {
            $reference === $order->reference => null,
            $reference === null => AdminOrderImport::message('order_reference', 'required'),
            mb_strlen($reference) > 64 => AdminOrderImport::message('order_reference', 'too_long', ['max' => 64]),
            Order::whereKeyNot($order->id)->whereRaw('LOWER(reference) = ?', [mb_strtolower($reference)])->exists() => AdminOrderImport::message('order_reference', 'reference_taken', ['reference' => $reference]),
            default => null,
        };
    }

    /** @return list<array{item: ?OrderItem, product: ?Product, quantity: int, price: int, discount: int}> */
    private function lines(array $input, array $amounts, Collection $items, Collection $products, Collection $sellable, bool $locked, array &$errors): array
    {
        $requiresStock = CatalogueTotals::requiresStock();
        $bySku = $products->keyBy(fn (Product $product) => mb_strtolower((string) $product->sku));
        $lines = [];
        $used = $seen = [];
        foreach ($input as $index => $row) {
            $fail = function (string $column, string $error, array $replace = []) use (&$errors, $index) {
                $errors[$index][$column] ??= AdminOrderImport::message($column, $error, $replace);
            };
            $item = null;
            if (! empty($row['id'])) {
                $item = $items->get((int) $row['id']);
                if (! $item || isset($seen[$item->id])) {
                    throw ValidationException::withMessages(['order' => __('order-edit.outdated')]);
                }
                $seen[$item->id] = true;
                $product = $products->get($item->product_id);
            } else {
                $sku = trim((string) ($row['sku'] ?? ''));
                $product = $bySku->get(mb_strtolower($sku));
                if ($sku === '' || ! $product || ! $sellable->has($product->id)) {
                    $fail('sku', $sku === '' ? 'required' : 'unknown_sku', ['sku' => $sku]);

                    continue;
                }
                if (isset($used[$product->id])) {
                    $fail('sku', 'duplicate_sku', ['sku' => $sku]);
                }
            }
            if ($product) {
                $used[$product->id] = true;
            }
            ['quantity' => $quantity, 'price' => $price] = $amounts[$index];
            if ($quantity === null || $price === null) {
                // Keep the line, so a mistyped cell is not mistaken for a removed or resized product.
                $lines[] = ['item' => $item, 'product' => $product, 'quantity' => (int) ($quantity ?? $item?->quantity), 'price' => (int) ($price ?? $item?->price), 'discount' => 0];

                continue;
            }
            if ($product && ! $locked && (! $item || $quantity !== (int) $item->quantity)) {
                if ($quantity < max(1, (int) $product->minimum_order)) {
                    $fail('quantity', 'below_minimum', ['min' => max(1, (int) $product->minimum_order)]);
                } elseif ($requiresStock && $quantity > (int) $item?->quantity && $quantity > (int) $product->stock_quantity) {
                    $fail('quantity', 'over_stock', ['stock' => (int) $product->stock_quantity]);
                }
            }
            $discount = $item ? self::discount($item, $quantity, $price) : 0;
            $cost = (int) ($item?->vendor_cost ?? $product?->vendor_cost);
            if ((! $item || $price !== (int) $item->price) && $price * $quantity - $discount < $cost * $quantity) {
                auth()->user()?->can('catalogue.vendor-cost')
                    ? $fail('unit_price', 'below_cost', ['price' => number_format($cost / 100, 2)])
                    : $fail('unit_price', 'below_cost_hidden');
            }
            $lines[] = compact('item', 'product', 'quantity', 'price', 'discount');
        }

        return $lines;
    }

    /** VAT is only worked out again when the products changed, so correcting an address never moves an old total. */
    private function totals(Order $order, array $lines, int $delivery, bool $recalculate): array
    {
        if (! $recalculate) {
            return ['subtotal' => (int) $order->subtotal, 'tax' => (int) $order->tax,
                'total' => (int) $order->total - (int) $order->delivery_charges + $delivery];
        }
        $groups = collect($lines)->groupBy(fn ($line) => $line['product']?->id ?? 0);
        $totals = CatalogueTotals::calculate(
            $groups->map(fn ($group) => $group[0]['product'] ?? (new Product)->forceFill(['id' => 0, 'vat_basis_points' => 1500])),
            [],
            $groups->map(fn ($group) => ['net' => $group->sum(fn ($line) => $line['price'] * $line['quantity'] - $line['discount'])])->all(),
        );
        $totals['total'] += $delivery;

        return $totals;
    }

    private function changes(Order $order, array $data, Collection $removed, Collection $added, Collection $resized, Collection $repriced): array
    {
        $fields = [];
        foreach ([...self::ORDER_COLUMNS, 'total'] as $column) {
            $before = $column === 'required_delivery_date' ? substr((string) $order->$column, 0, 10) : $order->$column;
            if ((string) $before !== (string) $data[$column]) {
                $fields[$column] = ['before' => $before, 'after' => $data[$column]];
            }
        }
        if (isset($fields['warehouse_id'])) {
            $names = Warehouse::whereKey(array_filter(array_values($fields['warehouse_id'])))->pluck('name', 'id');
            $fields['warehouse_id'] = array_map(fn ($id) => $id ? $names[$id] ?? null : null, $fields['warehouse_id']);
        }

        return array_filter([
            'added' => $added->map(fn ($line) => ['name' => $line['product']->name, 'quantity' => $line['quantity']])->values()->all(),
            'removed' => $removed->map(fn (OrderItem $item) => ['name' => $item->name, 'quantity' => (int) $item->quantity])->values()->all(),
            'quantities' => $resized->map(fn ($line) => ['name' => $line['item']->name, 'before' => (int) $line['item']->quantity, 'after' => $line['quantity']])->values()->all(),
            'prices' => $repriced->map(fn ($line) => ['name' => $line['item']->name, 'before' => (int) $line['item']->price, 'after' => $line['price']])->values()->all(),
            'fields' => $fields,
        ]);
    }

    private function applyLines(Order $order, Collection $removed, Collection $added, Collection $resized, Collection $repriced, Collection $products, User $admin): void
    {
        $supplier = fn (OrderItem $item) => $item->vendor_id ?? $products->get($item->product_id)?->vendor_id;
        $vendors = $removed->toBase()->map($supplier);
        foreach ($repriced as $line) {
            $line['item']->update(['price' => $line['price'], 'discount_total' => $line['discount']]);
        }
        if ($removed->isEmpty() && $added->isEmpty() && $resized->isEmpty()) {
            return;
        }

        ProcurementChange::whereIn('order_item_id', $resized->pluck('item.id'))->where('status', 'pending')->update(['status' => 'withdrawn']);
        StockReservation::whereIn('order_item_id', $resized->pluck('item.id'))->where('status', 'reserved')->update(['status' => 'released']);
        $route = [];
        foreach ($resized as $line) {
            // Sourcing starts again from the new quantity; the cost agreed with the vendor stays.
            $line['item']->update(['quantity' => $line['quantity'], 'discount_total' => $line['discount'], 'warehouse_quantity' => 0, 'procurement_quantity' => null]);
            $route[] = $line['item']->id;
            $vendors->push($supplier($line['item']));
        }
        $removed->each->delete();
        foreach ($added as $line) {
            $item = $order->items()->create(['product_id' => $line['product']->id, 'name' => $line['product']->catalogText('name'),
                'quantity' => $line['quantity'], 'price' => $line['price'], 'discount_total' => 0]);
            $route[] = $item->id;
            $vendors->push($supplier($item));
        }
        $this->stock->route($order, $route);
        $this->informVendors($order, $vendors->filter()->unique()->values()->all(), $admin);
    }

    /** Opens, reopens or withdraws each affected vendor's request so it matches the lines they now supply. */
    private function informVendors(Order $order, array $vendorIds, User $admin): void
    {
        $eligible = Vendor::eligibleForCatalogue()->whereKey($vendorIds)->pluck('id')->flip();
        foreach (Vendor::whereKey($vendorIds)->orderBy('id')->get() as $vendor) {
            $task = Procurement::where('order_id', $order->id)->where('vendor_id', $vendor->id)->lockForUpdate()->first();
            $supplies = OrderItem::forVendor($vendor)->where('order_id', $order->id)->exists();
            if (! $task) {
                if ($supplies && $eligible->has($vendor->id) && $created = $this->procurement->open($order, $vendor)) {
                    Notification::send($this->sourcing->vendorUsers($vendor), new ProcurementUpdate($created, 'assigned'));
                }

                continue;
            }
            if ($task->cancelled_at || (! $supplies && $task->reason === 'reassigned')) {
                continue;
            }
            if (! $supplies) {
                $task->stop('reassigned', $admin->id);
                $task->changes()->where('status', 'pending')->update(['status' => 'withdrawn']);
                $task->update(['reason' => 'reassigned']);
            } else {
                if ($task->reason === 'reassigned') {
                    $task->update(['reason' => null, 'closed_at' => null, 'closed_by' => null, 'last_notice_at' => now()]);
                }
                // Saves the vendor's cost on lines added to a request that is already open.
                $this->procurement->open($order, $vendor);
                $task->refresh()->refreshStatus();
            }
            Notification::send($this->sourcing->vendorUsers($vendor), new ProcurementUpdate($task, 'order_changed'));
        }
    }

    /** A delivery that has not left yet goes to the corrected address. */
    private function redirectDeliveries(Order $order): void
    {
        foreach (PickupTask::where('order_id', $order->id)->where('direction', 'delivery')
            ->whereIn('status', ['unassigned', 'assigned', 'accepted', 'exception'])->lockForUpdate()->get() as $delivery) {
            $delivery->update(['destination' => ['address' => $order->delivery_address] + ($delivery->destination ?? [])]);
        }
    }
}
