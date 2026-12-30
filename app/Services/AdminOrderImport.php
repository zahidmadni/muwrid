<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductCatalogue\CatalogueTotals;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates orders for one buyer from an admin-uploaded workbook. One row per product line;
 * rows sharing an order_reference form one order. The whole file is validated first and
 * nothing is created unless every row is valid.
 */
final class AdminOrderImport
{
    public const MAX_ROWS = 2000;

    public const MAX_ORDERS = 200;

    /** Line fields come right after the reference so the cells most often fixed are visible without scrolling. */
    public const COLUMNS = [
        'order_reference', 'sku', 'quantity', 'unit_price', 'order_date', 'warehouse_code', 'receiver_name', 'receiver_mobile',
        'delivery_address', 'expected_delivery_date', 'payment_type', 'payment_method', 'payment_within_days',
        'delivery_charges', 'cod_amount', 'notes',
    ];

    public const REQUIRED = [
        'order_reference', 'sku', 'quantity', 'unit_price',
    ];

    /** Fields that describe the order rather than a line; later rows of an order may leave them blank. */
    public const ORDER_FIELDS = [
        'order_date', 'warehouse_code', 'receiver_name', 'receiver_mobile', 'delivery_address', 'expected_delivery_date',
        'payment_type', 'payment_method', 'payment_within_days', 'delivery_charges', 'cod_amount', 'notes',
    ];

    public const PAYMENT_TYPES = ['paid', 'credit'];

    public const PAYMENT_METHODS = ['cash', 'pos', 'bank_transfer'];

    private array $errors = [];

    /** Whether prices below the vendor cost are refused. On for orders entered by hand; uploaded files keep their prices. */
    private bool $aboveCost = false;

    public static function template(): string
    {
        $example = [
            ['SO-1001', 'MW-0001', '5', '40.00', '2026-12-15', 'WH-MAIN', 'Ahmed Ali', '0501234567', 'Riyadh, King Fahd Rd, Building 12', '2026-12-18', 'paid', 'cash', '', '25.00', '225.00', 'Call before delivery'],
            ['SO-1001', 'MW-0002', '2', '15.50', '', '', '', '', '', '', '', '', '', '', '', ''],
            ['SO-1002', 'MW-0003', '10', '8.75', '2026-12-15', 'WH-MAIN', 'Sara Omar', '0559876543', 'Jeddah, Tahlia St, Office 4', '2026-12-20', 'credit', '', '30', '0', '0', ''],
        ];

        return CatalogueWorkbook::write([
            'Orders' => [self::COLUMNS],
            'Instructions' => array_map(fn ($line) => [$line], array_values(__('order-import.instructions'))),
            'Example' => [self::COLUMNS, ...$example],
            'Warehouses' => [['warehouse_code', 'name'], ...Warehouse::where('active', true)->orderBy('code')->get(['code', 'name'])
                ->map(fn (Warehouse $warehouse) => [$warehouse->code, $warehouse->name])->all()],
        ]);
    }

    /**
     * Reads an uploaded workbook into editable rows: [['line' => excel row number, 'values' => [column => string]]].
     * Unknown columns are ignored; missing required columns reject the file.
     */
    public function parse(string $path): array
    {
        [$header, $rows] = CatalogueWorkbook::table($path, self::MAX_ROWS);
        $missing = array_diff(self::REQUIRED, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('order-import.missing_columns', ['columns' => implode(', ', $missing)])]);
        }
        $parsed = [];
        foreach ($rows as $line => $row) {
            $values = [];
            foreach (self::COLUMNS as $column) {
                $cell = $row[$column] ?? null;
                $value = $cell['value'] ?? '';
                // Cells typed as dates in Excel arrive as day serials counted from 1899-12-30.
                if ($cell && ! $cell['text'] && in_array($column, ['order_date', 'expected_delivery_date'], true)
                    && preg_match('/^[0-9]{5}(\.0+)?$/D', $value)) {
                    $value = CarbonImmutable::create(1899, 12, 30)->addDays((int) $value)->toDateString();
                }
                $values[$column] = $value;
            }
            $parsed[] = ['line' => $line, 'values' => $values];
        }

        return $parsed;
    }

    /** Normalises client-edited rows to the same shape parse() returns. */
    public static function normalise(array $rows): array
    {
        return array_values(array_map(fn ($row) => [
            'line' => (int) ($row['line'] ?? 0),
            'values' => array_combine(self::COLUMNS, array_map(
                fn ($column) => is_scalar($row['values'][$column] ?? null) ? trim((string) $row['values'][$column]) : '',
                self::COLUMNS,
            )),
        ], $rows));
    }

    /**
     * Validates every row without saving anything.
     *
     * @return array<int, array<string, string>> errors keyed by row index, then column
     */
    public function validate(array $rows, string $source = 'admin_import'): array
    {
        $this->errors = [];
        $this->aboveCost = $source === 'admin_manual';
        $this->prepare($rows, false);

        return $this->errors;
    }

    /**
     * Re-validates with row locks and creates the orders when every cell is valid.
     *
     * @return array{0: list<Order>, 1: array<int, array<string, string>>}
     */
    /**
     * Creates the orders when every row is valid. Each order records which admin created it and, for
     * imports, the batch (one per submit) and file name, so admins can trace it later.
     */
    public function submit(array $rows, User $buyer, string $source = 'admin_import', ?string $file = null): array
    {
        $origin = ['source' => $source, 'created_by' => auth()->id(),
            'import_batch' => $source === 'admin_import' ? (string) Str::uuid() : null,
            'import_file' => $source === 'admin_import' && $file ? mb_substr(basename($file), 0, 255) : null];

        $this->aboveCost = $source === 'admin_manual';

        return DB::transaction(function () use ($rows, $buyer, $origin) {
            $this->errors = [];
            $orders = $this->prepare($rows, true);
            if ($this->errors !== []) {
                return [[], $this->errors];
            }

            return [array_map(fn (array $order) => $this->create($order, $buyer, $origin), $orders), []];
        }, 3);
    }

    private function prepare(array $rows, bool $lock): array
    {
        $orders = [];
        foreach ($rows as $index => $row) {
            $value = fn (string $key) => $row['values'][$key] ?? '';
            $reference = $value('order_reference');
            if ($reference === '') {
                $this->fail($index, 'order_reference', 'required');

                continue;
            }
            if (mb_strlen($reference) > 64) {
                $this->fail($index, 'order_reference', 'too_long', ['max' => 64]);

                continue;
            }
            $key = mb_strtolower($reference);
            if (! isset($orders[$key])) {
                if (count($orders) >= self::MAX_ORDERS) {
                    $this->fail($index, 'order_reference', 'too_many_orders', ['max' => self::MAX_ORDERS]);

                    continue;
                }
                $orders[$key] = ['reference' => $reference, 'index' => $index, 'fields' => [], 'lines' => []];
                foreach (self::ORDER_FIELDS as $field) {
                    $orders[$key]['fields'][$field] = $value($field);
                }
            } else {
                foreach (self::ORDER_FIELDS as $field) {
                    $given = $value($field);
                    if ($given !== '' && $given !== $orders[$key]['fields'][$field]) {
                        $this->fail($index, $field, 'order_field_differs', ['reference' => $orders[$key]['reference']]);
                    }
                }
            }
            $orders[$key]['lines'][$index] = ['sku' => $value('sku'), 'quantity' => $value('quantity'), 'unit_price' => $value('unit_price')];
        }

        $existing = $orders === [] ? [] : Order::whereIn('reference', array_column($orders, 'reference'))->pluck('reference')
            ->map(fn ($reference) => mb_strtolower($reference))->all();
        $skus = collect($orders)->pluck('lines')->flatMap(fn ($lines) => array_column($lines, 'sku'))->filter()
            ->map(fn ($sku) => mb_strtolower($sku))->unique()->values()->all();
        $products = $skus === [] ? collect() : Product::visibleToCustomers()->whereIn(DB::raw('LOWER(sku)'), $skus)->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get()
            ->keyBy(fn (Product $product) => mb_strtolower($product->sku));
        $warehouses = Warehouse::where('active', true)->get()->keyBy(fn (Warehouse $warehouse) => mb_strtolower($warehouse->code));
        $requiresStock = CatalogueTotals::requiresStock();
        $prepared = [];
        $reserved = [];

        foreach ($orders as $key => $order) {
            $first = $order['index'];
            if (in_array($key, $existing, true)) {
                $this->fail($first, 'order_reference', 'reference_taken', ['reference' => $order['reference']]);
            }
            $data = $this->orderFields($first, $order['fields'], $warehouses);
            if (count($order['lines']) > BuyerOrderPricing::MAX_LINES) {
                $this->fail($first, 'order_reference', 'too_many_lines', ['max' => BuyerOrderPricing::MAX_LINES]);
            }

            $lines = [];
            foreach ($order['lines'] as $index => $line) {
                $sku = mb_strtolower($line['sku']);
                $product = $products->get($sku);
                if ($line['sku'] === '') {
                    $this->fail($index, 'sku', 'required');
                } elseif (! $product) {
                    $this->fail($index, 'sku', 'unknown_sku', ['sku' => $line['sku']]);
                } elseif (isset($lines[$sku])) {
                    $this->fail($index, 'sku', 'duplicate_sku', ['sku' => $line['sku']]);
                    $product = null;
                }
                $quantity = $this->integer($index, 'quantity', $line['quantity'], 1, BuyerOrderPricing::MAX_QUANTITY, true);
                $price = $this->money($index, 'unit_price', $line['unit_price'], true);
                if ($this->aboveCost && $product && $price !== null && $price < (int) $product->vendor_cost) {
                    auth()->user()?->can('catalogue.vendor-cost')
                        ? $this->fail($index, 'unit_price', 'below_cost', ['price' => number_format($product->vendor_cost / 100, 2)])
                        : $this->fail($index, 'unit_price', 'below_cost_hidden');
                }
                if ($product && $quantity !== null) {
                    $reserved[$product->id] = ($reserved[$product->id] ?? 0) + $quantity;
                    if ($quantity < max(1, (int) $product->minimum_order)) {
                        $this->fail($index, 'quantity', 'below_minimum', ['min' => max(1, (int) $product->minimum_order)]);
                    } elseif ($requiresStock && $reserved[$product->id] > (int) $product->stock_quantity) {
                        $this->fail($index, 'quantity', 'over_stock', ['stock' => (int) $product->stock_quantity]);
                    }
                    $lines[$sku] = ['product' => $product, 'quantity' => $quantity, 'price' => $price ?? 0];
                }
            }
            $prepared[] = ['reference' => $order['reference'], 'data' => $data, 'lines' => array_values($lines)];
        }

        return $prepared;
    }

    /**
     * Checks an existing order's edited details with the same rules as a new one.
     *
     * @return array{0: array, 1: list<array{quantity: ?int, price: ?int}>, 2: array<int, array<string, string>>}
     */
    public function check(array $fields, array $lines, ?Warehouse $current = null): array
    {
        $this->errors = [];
        $warehouses = Warehouse::where('active', true)->get()->when($current, fn ($all) => $all->push($current))
            ->keyBy(fn (Warehouse $warehouse) => mb_strtolower($warehouse->code));
        $data = $this->orderFields(0, $fields, $warehouses);
        $amounts = [];
        foreach ($lines as $index => $line) {
            $amounts[$index] = [
                'quantity' => $this->integer($index, 'quantity', trim((string) ($line['quantity'] ?? '')), 1, BuyerOrderPricing::MAX_QUANTITY, true),
                'price' => $this->money($index, 'unit_price', trim((string) ($line['unit_price'] ?? '')), true),
            ];
        }

        return [$data, $amounts, $this->errors];
    }

    public static function message(string $column, string $error, array $replace = []): string
    {
        return __('order-import.errors.'.$error, ['column' => __('order-import.columns.'.$column), ...$replace]);
    }

    private function orderFields(int $row, array $fields, Collection $warehouses): array
    {
        $value = fn (string $key) => $fields[$key] ?? '';
        $data = [];

        // A blank order date means the order is dated the day it is created.
        $orderedOn = $value('order_date') === '' ? CarbonImmutable::today() : $this->date($row, 'order_date', $value('order_date'));
        $expected = $value('expected_delivery_date') === '' ? null : $this->date($row, 'expected_delivery_date', $value('expected_delivery_date'));
        if ($orderedOn && $expected && $expected->lt($orderedOn)) {
            $this->fail($row, 'expected_delivery_date', 'delivery_before_order');
        }
        $data['ordered_on'] = $orderedOn?->toDateString();
        $data['required_delivery_date'] = $expected?->toDateString();

        $warehouse = $warehouses->get(mb_strtolower($value('warehouse_code')));
        // Warehouse, delivery address, expected date and payment type are optional; blanks are stored as empty.
        if ($value('warehouse_code') !== '' && ! $warehouse) {
            $this->fail($row, 'warehouse_code', 'unknown_warehouse', ['code' => $value('warehouse_code')]);
        }
        $data['warehouse_id'] = $warehouse?->id;

        if (mb_strlen($value('receiver_name')) > 120) {
            $this->fail($row, 'receiver_name', 'too_long', ['max' => 120]);
        }
        $data['receiver_name'] = $value('receiver_name') ?: null;
        $mobile = preg_replace('/[\s\-()]/', '', $value('receiver_mobile'));
        if ($mobile !== '' && ! preg_match('/^\+?[0-9]{7,15}$/D', $mobile)) {
            $this->fail($row, 'receiver_mobile', 'invalid_mobile');
        }
        $data['receiver_mobile'] = $mobile ?: null;

        $address = $value('delivery_address');
        if (mb_strlen($address) > 1000) {
            $this->fail($row, 'delivery_address', 'too_long', ['max' => 1000]);
        }
        $data['delivery_address'] = $address;

        $type = mb_strtolower($value('payment_type'));
        $method = str_replace([' ', '-'], '_', mb_strtolower($value('payment_method')));
        if ($type !== '' && ! in_array($type, self::PAYMENT_TYPES, true)) {
            $this->fail($row, 'payment_type', 'invalid_choice', ['choices' => implode(', ', self::PAYMENT_TYPES)]);
        }
        $data['payment_type'] = $type ?: null;
        $data['payment_method'] = null;
        $data['payment_within_days'] = null;
        if ($type === 'paid') {
            if ($method === '') {
                $this->fail($row, 'payment_method', 'required_when_paid');
            } elseif (! in_array($method, self::PAYMENT_METHODS, true)) {
                $this->fail($row, 'payment_method', 'invalid_choice', ['choices' => implode(', ', self::PAYMENT_METHODS)]);
            }
            $data['payment_method'] = $method ?: null;
        } elseif ($type === 'credit') {
            if ($value('payment_within_days') === '') {
                $this->fail($row, 'payment_within_days', 'required_when_credit');
            } else {
                $data['payment_within_days'] = $this->integer($row, 'payment_within_days', $value('payment_within_days'), 1, 365);
            }
        }

        $data['delivery_charges'] = $this->money($row, 'delivery_charges', $value('delivery_charges')) ?? 0;
        $data['cod_amount'] = $this->money($row, 'cod_amount', $value('cod_amount')) ?? 0;
        if (mb_strlen($value('notes')) > 2000) {
            $this->fail($row, 'notes', 'too_long', ['max' => 2000]);
        }
        $data['notes'] = $value('notes') ?: null;

        return $data;
    }

    private function create(array $order, User $buyer, array $origin): Order
    {
        $lines = collect($order['lines']);
        $totals = CatalogueTotals::calculate(
            $lines->pluck('product'),
            $lines->mapWithKeys(fn ($line) => [$line['product']->id => $line['quantity']])->all(),
            $lines->mapWithKeys(fn ($line) => [$line['product']->id => ['net' => $line['price'] * $line['quantity']]])->all(),
        );
        $total = $totals['total'] + $order['data']['delivery_charges'];
        if ($total > 4294967295) {
            throw ValidationException::withMessages(['file' => __('order-import.total_limit', ['reference' => $order['reference']])]);
        }

        $model = $buyer->company->orders()->create([
            ...$order['data'], 'subtotal' => $totals['subtotal'], 'tax' => $totals['tax'], 'total' => $total,
            'user_id' => $buyer->id, 'reference' => $order['reference'], ...$origin,
            'number' => 'LW-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
            'status' => 'pending', 'department' => '', 'priority' => 'normal',
        ]);
        $model->items()->createMany(array_map(fn (array $line) => [
            'product_id' => $line['product']->id, 'name' => $line['product']->catalogText('name'),
            'quantity' => $line['quantity'], 'price' => $line['price'], 'discount_total' => 0,
        ], $order['lines']));
        app(StockRouting::class)->route($model);
        app(ProcurementReminders::class)->start($model);
        $manual = $origin['source'] === 'admin_manual';
        AdminAction::record($manual ? 'order.created' : 'order.imported', $model,
            'Order '.$model->number.' ('.$order['reference'].') '.($manual ? 'created' : 'imported').' for '.$buyer->name.'.', [
            'reference' => $order['reference'], 'buyer_id' => $buyer->id, 'buyer' => $buyer->name, 'company' => $buyer->company?->name,
            'source' => $origin['source'], 'import_batch' => $origin['import_batch'], 'import_file' => $origin['import_file'],
            'lines' => count($order['lines']), 'total' => $total,
        ]);

        return $model;
    }

    private function date(int $row, string $field, string $value): ?CarbonImmutable
    {
        if ($value === '') {
            $this->fail($row, $field, 'required');

            return null;
        }
        $date = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) ? CarbonImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (! $date || $date->format('Y-m-d') !== $value) {
            $this->fail($row, $field, 'invalid_date');

            return null;
        }

        return $date;
    }

    private function integer(int $row, string $field, string $value, int $min, int $max, bool $required = false): ?int
    {
        if ($value === '') {
            if ($required) {
                $this->fail($row, $field, 'required');
            }

            return null;
        }
        if (! preg_match('/^[0-9]{1,9}(\.0+)?$/D', $value) || (int) $value < $min || (int) $value > $max) {
            $this->fail($row, $field, 'invalid_integer', ['min' => $min, 'max' => $max]);

            return null;
        }

        return (int) $value;
    }

    /** Parses a SAR amount with up to two decimals into halalas. */
    private function money(int $row, string $field, string $value, bool $required = false): ?int
    {
        if ($value === '') {
            if ($required) {
                $this->fail($row, $field, 'required');
            }

            return null;
        }
        if (! preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,2})0*)?$/D', $value, $match)) {
            $this->fail($row, $field, 'invalid_amount');

            return null;
        }

        return (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
    }

    private function fail(int $row, string $column, string $error, array $replace = []): void
    {
        $this->errors[$row][$column] ??= self::message($column, $error, $replace);
    }
}
