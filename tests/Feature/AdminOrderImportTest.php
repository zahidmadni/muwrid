<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AdminOrderImport;
use App\Services\PlatformAccess;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminOrderImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create(['name' => 'Platform Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function buyer(string $email = 'buyer@example.test'): User
    {
        $account = app(WorkspaceService::class)->create([
            'name' => 'Buyer', 'company' => 'Customer Co', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($account->company_id);
        $account->syncRoles(['Buyer']);
        setPermissionsTeamId(null);

        return $account;
    }

    private function product(string $sku, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'name' => 'Product '.$sku, 'sku' => $sku, 'category' => 'Office', 'price' => 1000, 'vat_basis_points' => 1500,
            'description' => 'Office supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
            'stock_quantity' => 200, 'minimum_order' => 1,
        ]);
    }

    private function preview(User $admin, array $rows, ?array $header = null): TestResponse
    {
        $file = CatalogueWorkbook::write(['Orders' => [$header ?? AdminOrderImport::COLUMNS, ...$rows]]);

        return $this->actingAs($admin)->post('/en/order-fulfillment/import/preview', [
            'file' => new UploadedFile($file, 'orders.xlsx', test: true),
        ], ['Accept' => 'application/json']);
    }

    private function submit(User $admin, User $buyer, array $rows): TestResponse
    {
        return $this->actingAs($admin)->postJson('/en/order-fulfillment/import', [
            'company_id' => $buyer->company_id, 'buyer_id' => $buyer->id, 'rows' => $rows,
        ]);
    }

    private function row(array $values): array
    {
        return array_map(fn ($column) => $values[$column] ?? '', AdminOrderImport::COLUMNS);
    }

    private function editable(array $values, int $line = 2): array
    {
        return ['line' => $line, 'values' => array_combine(AdminOrderImport::COLUMNS, $this->row($values))];
    }

    private function valid(string $reference = 'SO-1', array $overrides = []): array
    {
        return $overrides + ['order_reference' => $reference, 'order_date' => '2026-12-15', 'warehouse_code' => 'WH-MAIN',
            'delivery_address' => 'Riyadh', 'expected_delivery_date' => '2026-12-18', 'sku' => 'MW-1', 'quantity' => '1',
            'unit_price' => '10', 'payment_type' => 'paid', 'payment_method' => 'cash'];
    }

    public function test_preview_returns_rows_and_cell_errors_and_validate_rechecks_edits(): void
    {
        $admin = $this->admin();
        Warehouse::create(['name' => 'Main', 'code' => 'WH-MAIN']);
        $this->product('MW-1', ['stock_quantity' => 5]);

        $response = $this->preview($admin, [
            $this->row($this->valid('A')),
            $this->row($this->valid('B', ['sku' => 'NOPE'])),
            $this->row($this->valid('C', ['warehouse_code' => 'XX', 'payment_type' => 'credit'])),
            $this->row($this->valid('D', ['order_date' => '15/12/2026', 'quantity' => 'ABC'])),
        ])->assertOk()->assertJsonCount(4, 'rows')->assertJsonPath('rows.0.line', 2)->assertJsonPath('rows.3.values.quantity', 'ABC');

        $errors = $response->json('errors');
        $this->assertArrayNotHasKey(0, $errors);
        $this->assertSame('SKU NOPE was not found in the catalogue. Type in the cell to search for the right product.', $errors[1]['sku']);
        $this->assertSame('Warehouse XX was not found or is inactive.', $errors[2]['warehouse_code']);
        $this->assertSame('Required when payment type is credit.', $errors[2]['payment_within_days']);
        $this->assertSame('Use a date like 2026-12-20.', $errors[3]['order_date']);
        $this->assertSame('Enter a whole number from 1 to 1000000.', $errors[3]['quantity']);

        $rows = $response->json('rows');
        $rows[1]['values']['sku'] = 'mw-1';
        $rows[2]['values']['warehouse_code'] = 'wh-main';
        $rows[2]['values']['payment_within_days'] = '30';
        $rows[3]['values']['order_date'] = '2026-12-15';
        $rows[3]['values']['quantity'] = '0';
        $this->actingAs($admin)->postJson('/en/order-fulfillment/import/validate', ['rows' => $rows])->assertOk()
            ->assertJsonPath('errors.3.quantity', 'Enter a whole number from 1 to 1000000.')->assertJsonCount(1, 'errors');
        $rows[3]['values']['quantity'] = '1';
        $this->actingAs($admin)->postJson('/en/order-fulfillment/import/validate', ['rows' => $rows])->assertOk()->assertExactJson(['errors' => []]);
        $this->assertSame(0, Order::count());
    }

    public function test_submit_creates_orders_for_one_buyer(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Warehouse::create(['name' => 'Main', 'code' => 'WH-MAIN']);
        $this->product('MW-1');
        $this->product('MW-2', ['vat_basis_points' => 0]);
        $first = ['order_reference' => 'SO-1', 'order_date' => '2026-12-15', 'warehouse_code' => 'wh-main', 'receiver_name' => 'Ahmed',
            'receiver_mobile' => '050 123 4567', 'delivery_address' => 'Riyadh', 'expected_delivery_date' => '2026-12-18',
            'payment_type' => 'paid', 'payment_method' => 'Bank Transfer', 'delivery_charges' => '25', 'cod_amount' => '0', 'notes' => 'Gate 2'];

        $this->submit($admin, $buyer, [
            $this->editable($first + ['sku' => 'MW-1', 'quantity' => '2', 'unit_price' => '40.00'], 2),
            $this->editable(['order_reference' => 'SO-1', 'sku' => 'mw-2', 'quantity' => '3', 'unit_price' => '15.5'], 3),
            $this->editable($this->valid('SO-2', ['payment_type' => 'credit', 'payment_method' => '', 'payment_within_days' => '30', 'unit_price' => '9.99']), 4),
        ])->assertOk()->assertJsonPath('message', '2 orders imported.');

        $order = Order::where('reference', 'SO-1')->sole();
        $this->assertSame($buyer->id, $order->user_id);
        $this->assertSame($buyer->company_id, $order->company_id);
        $this->assertSame('pending', $order->status);
        $this->assertSame(8000 + 4650, (int) $order->subtotal);
        $this->assertSame(1200, (int) $order->tax);
        $this->assertSame(8000 + 4650 + 1200 + 2500, (int) $order->total);
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('0501234567', $order->receiver_mobile);
        $this->assertSame([4000, 1550], $order->items()->orderBy('id')->pluck('price')->map(fn ($price) => (int) $price)->all());
        $this->assertSame(30, (int) Order::where('reference', 'SO-2')->sole()->payment_within_days);
    }

    public function test_submit_rejects_invalid_rows_and_foreign_buyers_without_creating_orders(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $other = $this->buyer('other@example.test');
        Warehouse::create(['name' => 'Main', 'code' => 'WH-MAIN']);
        $this->product('MW-1');

        $this->submit($admin, $buyer, [$this->editable($this->valid('X', ['sku' => 'NOPE']))])->assertUnprocessable()
            ->assertJsonPath('invalid', true)->assertJsonPath('errors.0.sku', 'SKU NOPE was not found in the catalogue. Type in the cell to search for the right product.');
        $this->actingAs($admin)->postJson('/en/order-fulfillment/import', [
            'company_id' => $buyer->company_id, 'buyer_id' => $other->id, 'rows' => [$this->editable($this->valid())],
        ])->assertUnprocessable()->assertJsonValidationErrors('buyer_id');
        $this->assertSame(0, Order::count());

        $this->submit($admin, $buyer, [$this->editable($this->valid('SO-9'))])->assertOk();
        $this->submit($admin, $buyer, [$this->editable($this->valid('SO-9'))])->assertUnprocessable()
            ->assertJsonPath('errors.0.order_reference', 'Order reference SO-9 already exists.');
        $this->preview($admin, [['x']], ['order_reference'])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', fn ($message) => str_starts_with($message, 'Missing required columns:'));
    }

    public function test_only_reference_and_line_fields_are_required(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $this->product('MW-1');
        $bare = ['order_reference' => 'B-1', 'sku' => 'MW-1', 'quantity' => '2', 'unit_price' => '10'];

        $this->actingAs($admin)->postJson('/en/order-fulfillment/import/validate', ['rows' => [$this->editable($bare)]])
            ->assertOk()->assertExactJson(['errors' => []]);
        $this->actingAs($admin)->postJson('/en/order-fulfillment/import', [
            'buyer_id' => $buyer->id, 'file_name' => 'march-orders.xlsx', 'rows' => [$this->editable($bare)],
        ])->assertOk();
        $order = Order::where('reference', 'B-1')->sole();
        $this->assertSame('admin_import', $order->source);
        $this->assertSame($admin->id, (int) $order->created_by);
        $this->assertSame('march-orders.xlsx', $order->import_file);
        $this->assertNotNull($order->import_batch);
        $this->assertDatabaseHas('admin_actions', ['action' => 'order.imported', 'subject_id' => $order->id, 'actor_id' => $admin->id]);
        $this->actingAs($admin)->getJson('/en/order-fulfillment/'.$order->id)->assertOk()
            ->assertJsonPath('origin.source', 'admin_import')->assertJsonPath('origin.file', 'march-orders.xlsx');
        $this->actingAs($admin)->get('/en/order-fulfillment/activity?batch='.$order->import_batch)->assertOk()
            ->assertSee($order->number)->assertSee('march-orders.xlsx');
        $this->actingAs($buyer)->get('/en/order-fulfillment/activity')->assertForbidden();
        $this->assertNull($order->warehouse_id);
        $this->assertNull($order->required_delivery_date);
        $this->assertNull($order->payment_type);
        $this->assertSame('', (string) $order->delivery_address);
        $this->assertSame(now()->toDateString(), \Illuminate\Support\Carbon::parse($order->ordered_on)->toDateString());

        // A file with only the four required columns is accepted.
        $this->preview($admin, [['B-2', 'MW-1', '1', '10']], ['order_reference', 'sku', 'quantity', 'unit_price'])->assertOk()
            ->assertJsonPath('rows.0.values.warehouse_code', '');
        // Values that are given are still checked.
        $errors = $this->actingAs($admin)->postJson('/en/order-fulfillment/import/validate', ['rows' => [
            $this->editable(['order_reference' => 'B-3'] + $bare + ['warehouse_code' => 'NOPE', 'payment_type' => 'later', 'expected_delivery_date' => '20/01/2027']),
        ]])->json('errors.0');
        $this->assertSame(['expected_delivery_date', 'payment_type', 'warehouse_code'], collect($errors)->keys()->sort()->values()->all());
    }

    public function test_reference_generator_returns_an_unused_reference_for_admins_only(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $this->getJson('/en/order-fulfillment/import/reference')->assertUnauthorized();
        $this->actingAs($buyer)->getJson('/en/order-fulfillment/import/reference')->assertForbidden();

        $reference = $this->actingAs($admin)->getJson('/en/order-fulfillment/import/reference')->assertOk()->json('reference');
        $this->assertMatchesRegularExpression('/^REF-'.now()->format('ymd').'-[A-Z0-9]{5}$/', $reference);
        $buyer->company->orders()->create([
            'user_id' => $buyer->id, 'number' => 'LW-TEST-1', 'reference' => strtolower($reference), 'status' => 'pending',
            'department' => '', 'delivery_address' => 'Riyadh', 'subtotal' => 0, 'tax' => 0, 'total' => 0,
        ]);
        $this->assertTrue(\App\Models\Order::referenceTaken($reference));
        $this->assertNotSame($reference, $this->getJson('/en/order-fulfillment/import/reference')->assertOk()->json('reference'));
    }

    public function test_manual_create_makes_one_order_and_maps_errors_to_fields(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Warehouse::create(['name' => 'Main', 'code' => 'WH-MAIN']);
        $this->product('MW-1');
        $manual = fn (array $rows) => $this->actingAs($admin)->postJson('/en/order-fulfillment/import', [
            'buyer_id' => $buyer->id, 'source' => 'manual', 'rows' => $rows,
        ]);

        $manual([$this->editable($this->valid('M-1', ['quantity' => '0']))])->assertUnprocessable()->assertJsonPath('invalid', true)
            ->assertJsonStructure(['errors' => ['0' => ['quantity']]]);
        $manual([$this->editable($this->valid('M-1')), $this->editable($this->valid('M-2'), 3)])->assertUnprocessable()
            ->assertJsonValidationErrors('rows');
        $this->assertSame(0, Order::count());

        $manual([$this->editable($this->valid('M-1', ['order_date' => '', 'expected_delivery_date' => '2099-01-01', 'delivery_charges' => '15', 'cod_amount' => '26.50']))])->assertOk()
            ->assertJsonPath('message', fn ($message) => str_starts_with($message, 'Order LW-') && str_ends_with($message, ' created.'))
            ->assertJsonPath('url', fn ($url) => str_contains($url, '/order-fulfillment/'));
        $order = Order::sole();
        $this->assertSame('admin_manual', $order->source);
        $this->assertSame(now()->toDateString(), \Illuminate\Support\Carbon::parse($order->ordered_on)->toDateString());
        $this->assertSame(1000 + 150 + 1500, (int) $order->total);
        $this->assertSame(2650, (int) $order->cod_amount);
        $this->assertDatabaseHas('admin_actions', ['action' => 'order.created']);
        $this->actingAs($admin)->getJson('/en/order-fulfillment?q=M-1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reference', 'M-1');
        $this->actingAs($admin)->get('/en/order-fulfillment/'.$order->id)->assertOk()->assertSee('M-1');
    }

    public function test_manual_create_refuses_prices_below_the_vendor_cost(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Warehouse::create(['name' => 'Main', 'code' => 'WH-MAIN']);
        $this->product('MW-1', ['vendor_cost' => 800]);
        $row = fn (string $reference, string $price) => $this->editable($this->valid($reference, ['unit_price' => $price]));
        $send = fn (array $rows, string $source = 'manual', string $locale = 'en') => $this->actingAs($admin)
            ->postJson('/'.$locale.'/order-fulfillment/import', ['buyer_id' => $buyer->id, 'source' => $source, 'rows' => $rows]);
        $check = fn (string $source) => $this->actingAs($admin)
            ->postJson('/en/order-fulfillment/import/validate', ['source' => $source, 'rows' => [$row('LOW', '7.99')]])->assertOk();

        $message = 'Can’t be lower than the vendor cost (SAR 8.00).';
        $check('manual')->assertJsonPath('errors.0.unit_price', $message);
        $check('import')->assertExactJson(['errors' => []]);
        $send([$row('LOW', '7.99')])->assertUnprocessable()->assertJsonPath('errors.0.unit_price', $message);
        $send([$row('LOW', '7.99')], locale: 'ar')->assertUnprocessable()->assertJsonPath('errors.0.unit_price', 'لا يمكن أن يكون أقل من تكلفة المورد (8.00 ر.س).');
        $this->assertSame(0, Order::count());
        $send([$row('EQUAL', '8.00')])->assertOk();
        // Uploaded files keep the prices written in them, and products without a vendor cost have no limit.
        $send([$row('FILE', '7.99')], 'import')->assertOk();
        Product::where('sku', 'MW-1')->update(['vendor_cost' => null]);
        $send([$row('NOCOST', '0.50')])->assertOk();
        $this->assertSame(3, Order::count());
    }

    public function test_popup_config_template_buyers_and_access(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $this->actingAs($admin)->get('/en/order-fulfillment/import/template')->assertDownload('orders-import-template.xlsx');
        $this->actingAs($admin)->getJson('/en/order-fulfillment/import/buyers?company_id='.$buyer->company_id)
            ->assertOk()->assertJsonPath('0.id', $buyer->id);
        $other = $this->buyer('zed@example.test');
        $this->actingAs($admin)->getJson('/en/order-fulfillment/import/buyers')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.company_id', $buyer->company_id)->assertJsonStructure([['id', 'name', 'email', 'company_id', 'company']]);
        $this->actingAs($admin)->getJson('/en/order-fulfillment/import/buyers?q=zed')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $other->id);
        $this->actingAs($admin)->get('/en/order-fulfillment')->assertOk()->assertSee('import\/preview', false);
        $this->actingAs($admin)->get('/ar/order-fulfillment')->assertOk();

        $this->product('MW-77', ['name' => 'Blue Stapler']);
        $this->actingAs($admin)->getJson('/en/order-fulfillment/import/products?q=stapl')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.sku', 'MW-77')->assertJsonPath('0.price', '10.00');
        $this->actingAs($buyer)->getJson('/en/order-fulfillment/import/products?q=a')->assertForbidden();
        $this->actingAs($buyer)->get('/en/order-fulfillment/import/template')->assertForbidden();
        $this->actingAs($buyer)->postJson('/en/order-fulfillment/import/validate', ['rows' => []])->assertForbidden();
        $this->actingAs($buyer)->postJson('/en/order-fulfillment/import', [])->assertForbidden();
    }
}
