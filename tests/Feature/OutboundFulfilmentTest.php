<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\PickingTask;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use App\Services\BuyerOrderPricing;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OutboundFulfilmentTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['procurement.whatsapp.enabled' => false]);
        $this->buyer = app(\App\Services\WorkspaceService::class)->create(['company' => 'Buyer Co', 'name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'SecurePass123']);
        $this->company = $this->buyer->company;
        setPermissionsTeamId($this->company->id);
        $this->buyer->syncRoles('Buyer');
        setPermissionsTeamId(null);
        $this->buyer = $this->buyer->fresh();
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $user->assignRole(Role::where(['name' => $role, 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
        setPermissionsTeamId(null);

        return $user->fresh();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);

        return $admin;
    }

    /** An approved order fully covered by warehouse stock: 3 of SKU-A (stock 5) and 2 of SKU-B (stock 2). */
    private function order(): array
    {
        $vendor = User::factory()->create()->vendor()->create(['name_en' => 'Vendor', 'name_ar' => 'مورد', 'mobile' => '0501112233']);
        $make = fn (string $sku, int $stock) => Product::create(['vendor_id' => $vendor->id, 'name' => "Item $sku", 'sku' => $sku, 'barcode' => "BC$sku",
            'category' => 'Paper', 'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue',
            'stock_quantity' => 100, 'warehouse_quantity' => $stock]);
        $a = $make('A', 5);
        $b = $make('B', 2);
        $order = Order::create(['company_id' => $this->company->id, 'user_id' => $this->buyer->id, 'number' => 'ORD-OUT',
            'department' => 'Sales', 'delivery_address' => 'King Fahd Rd, Riyadh', 'subtotal' => 0, 'total' => 0, 'tax' => 0, 'status' => 'pending']);
        DB::transaction(fn () => app(BuyerOrderPricing::class)->saveItems($order, array_map(fn ($line) => [
            'id' => $line[0]->id, 'product' => ['name' => $line[0]->name, 'basePrice' => 1000], 'quantity' => $line[1], 'promotion' => ['offers' => []],
        ], [[$a, 3], [$b, 2]]), $this->buyer));
        $order->update(['status' => 'approved', 'subtotal' => 5000, 'tax' => 750, 'total' => 5750]);

        return [$order->fresh(), $a, $b];
    }

    public function test_picking_consumes_reservations_deducts_stock_and_records_shortages(): void
    {
        [$order, $a, $b] = $this->order();
        $staff = $this->staff('Warehouse Staff');
        $this->actingAs($staff)->get('/en/outbound/picking')->assertOk()->assertSee('ORD-OUT');
        $this->post('/en/outbound/orders/'.$order->id.'/picking')->assertRedirect();
        $task = PickingTask::firstOrFail();
        $this->assertSame('PK-'.str_pad((string) $task->id, 6, '0', STR_PAD_LEFT), $task->number);
        $this->post('/en/outbound/orders/'.$order->id.'/picking')->assertConflict();
        $lines = $task->lines()->get()->keyBy('product_id');
        $this->get('/en/outbound/picking/'.$task->id)->assertOk()->assertSee('data-codes="a|bca"', false);

        // Partial save: 2 of A picked.
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'save', 'picked' => [$lines[$a->id]->id => 2]])->assertRedirect();
        $this->assertSame(3, $a->fresh()->warehouse_quantity);
        $this->assertSame(2, (int) StockReservation::where('product_id', $a->id)->where('status', 'consumed')->sum('quantity'));
        $this->assertSame(1, (int) StockReservation::where('product_id', $a->id)->where('status', 'reserved')->sum('quantity'));
        $this->assertSame(-2, (int) StockMovement::where(['product_id' => $a->id, 'type' => 'pick'])->sum('quantity'));
        // Cannot go back down or over the line.
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'save', 'picked' => [$lines[$a->id]->id => 1]])->assertSessionHasErrors('picked.'.$lines[$a->id]->id);
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'save', 'picked' => [$lines[$a->id]->id => 4]])->assertSessionHasErrors('picked.'.$lines[$a->id]->id);

        // Complete with B one short → shortage blocks packing.
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'complete', 'picked' => [$lines[$a->id]->id => 3, $lines[$b->id]->id => 1]])->assertRedirect();
        $this->assertSame('short', $task->fresh()->status);
        $this->assertSame([2, 1], [$a->fresh()->warehouse_quantity, $b->fresh()->warehouse_quantity]);
        $this->assertSame(1, $lines[$b->id]->fresh()->short);
        $this->post('/en/outbound/orders/'.$order->id.'/packing', ['cartons' => 1])->assertSessionHasErrors('cartons');
        $this->post('/en/outbound/picking/'.$task->id.'/shortage', ['note' => 'Damaged'])->assertForbidden();

        $this->actingAs($this->admin())->post('/en/outbound/picking/'.$task->id.'/shortage', ['note' => 'One box damaged on shelf'])->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertSame(0, StockReservation::where('order_item_id', $lines[$b->id]->order_item_id)->where('status', 'reserved')->count());
    }

    public function test_full_outbound_flow_with_documents_and_courier_proof_of_delivery(): void
    {
        [$order, $a, $b] = $this->order();
        $admin = $this->admin();
        // Proforma is available once approved, for admin and the buyer; the delivery note only after packing.
        $this->actingAs($admin)->get('/en/outbound/orders/'.$order->id.'/proforma')->assertOk()
            ->assertSee('Proforma invoice')->assertSee('PI-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT))->assertSee('VAT (15%)')->assertSee('57.50');
        $this->get('/ar/outbound/orders/'.$order->id.'/proforma')->assertOk()->assertSee('فاتورة مبدئية')->assertSee('dir="rtl"', false);
        $this->get('/en/outbound/orders/'.$order->id.'/delivery-note')->assertNotFound();
        $this->get('/en/order-fulfillment/'.$order->id)->assertOk()->assertSee(__('fulfilment.create_picking'));
        $this->actingAs($this->buyer)->get('/en/orders/'.$order->id.'/proforma')->assertOk()->assertSee('ORD-OUT');
        $this->get('/en/orders/'.$order->id)->assertOk()->assertSee(route('orders.proforma', $order));

        $this->actingAs($admin)->post('/en/outbound/orders/'.$order->id.'/picking');
        $task = PickingTask::firstOrFail();
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'complete', 'picked' => $task->lines->mapWithKeys(fn ($l) => [$l->id => $l->quantity])->all()]);
        $this->assertSame('completed', $task->fresh()->status);

        $this->post('/en/outbound/orders/'.$order->id.'/packing', ['cartons' => 2, 'weight_kg' => 7.5, 'length_cm' => 40, 'width_cm' => 30, 'height_cm' => 25,
            'photo' => UploadedFile::fake()->image('cartons.jpg')])->assertRedirect('/en/outbound/packing');
        $order->refresh();
        $this->assertSame('processing', $order->status);
        $this->assertSame(2, $order->packing->cartons);
        $this->get('/en/outbound/orders/'.$order->id.'/delivery-note')->assertOk()->assertSee('Delivery note')->assertDontSee('VAT (15%)');

        $this->post('/en/outbound/orders/'.$order->id.'/delivery')->assertRedirect();
        $delivery = PickupTask::where('direction', 'delivery')->firstOrFail();
        $this->assertSame([$order->id, 'unassigned', 'King Fahd Rd, Riyadh'], [$delivery->order_id, $delivery->status, $delivery->destination['address']]);
        $this->assertCount(2, $delivery->contents);

        $courier = User::factory()->create();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $courier->assignRole(Role::where(['name' => 'Courier', 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
        setPermissionsTeamId(null);
        $this->patch('/en/pickups/'.$delivery->id.'/assignment', ['assignee' => 'courier', 'courier_id' => $courier->id])->assertRedirect();

        $url = '/en/pickups/'.$delivery->id;
        $this->actingAs($courier->fresh())->get($url)->assertOk()->assertSee('King Fahd Rd');
        $this->post($url.'/accept')->assertRedirect();
        $this->post($url.'/picked-up', ['photo' => UploadedFile::fake()->image('loaded.jpg')])->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->status);
        $this->get($url)->assertOk()->assertSee(__('fulfilment.receiver_name'));
        $this->post($url.'/delivered', ['photo' => UploadedFile::fake()->image('pod.jpg')])->assertSessionHasErrors('receiver_name', null, 'pickupDelivered');
        $this->assertSame('picked_up', $delivery->fresh()->status);
        $this->post($url.'/delivered', ['photo' => UploadedFile::fake()->image('pod.jpg'), 'receiver_name' => 'Ahmed Reception'])->assertRedirect();
        $delivery->refresh();
        $this->assertSame(['delivered', 'Ahmed Reception'], [$delivery->status, $delivery->receiver_name]);
        $this->assertNotNull($delivery->events()->where('type', 'delivered')->value('photo_path'));
        $this->assertSame('delivered', $order->fresh()->status);

        $this->actingAs($this->buyer)->get('/en/orders/'.$order->id)->assertOk()->assertSee(__('fulfilment.buyer.status.delivered'))->assertSee('Ahmed Reception');
    }

    public function test_carrier_delivery_access_rules_and_cancellation(): void
    {
        [$order] = $this->order();
        $deliveryAdmin = $this->staff('Delivery Admin');
        $warehouse = $this->staff('Warehouse Staff');
        $finance = $this->staff('Finance');

        $this->actingAs($finance)->get('/en/outbound/picking')->assertForbidden();
        $this->get('/en/outbound/deliveries')->assertForbidden();
        $this->get('/en/outbound/orders/'.$order->id.'/proforma')->assertOk();
        $this->actingAs($deliveryAdmin)->get('/en/outbound/picking')->assertForbidden();
        $this->post('/en/outbound/orders/'.$order->id.'/picking')->assertForbidden();
        $this->actingAs($warehouse)->get('/en/outbound/deliveries')->assertForbidden();
        $this->actingAs($this->buyer)->get('/en/outbound/picking')->assertForbidden();

        $this->actingAs($warehouse)->post('/en/outbound/orders/'.$order->id.'/picking');
        $task = PickingTask::firstOrFail();
        $this->put('/en/outbound/picking/'.$task->id, ['action' => 'complete', 'picked' => $task->lines->mapWithKeys(fn ($l) => [$l->id => $l->quantity])->all()]);
        $this->post('/en/outbound/orders/'.$order->id.'/packing', ['cartons' => 1])->assertRedirect();
        $this->post('/en/outbound/orders/'.$order->id.'/delivery')->assertForbidden();

        $this->actingAs($deliveryAdmin)->post('/en/outbound/orders/'.$order->id.'/delivery')->assertRedirect();
        $delivery = PickupTask::where('direction', 'delivery')->firstOrFail();
        $this->get('/en/pickups/'.$delivery->id)->assertOk();
        $carrier = \App\Models\ShippingCompany::create(['code' => 'FAST', 'name_en' => 'Fast Ship', 'name_ar' => 'شحن سريع', 'active' => true]);
        $this->patch('/en/pickups/'.$delivery->id.'/assignment', ['assignee' => 'carrier', 'shipping_company_id' => $carrier->id,
            'tracking_number' => 'TRK123', 'tracking_url' => 'https://track.example.test/TRK123'])->assertRedirect();
        $this->post('/en/outbound/deliveries/'.$delivery->id.'/picked_up')->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->status);
        $this->post('/en/outbound/deliveries/'.$delivery->id.'/delivered', ['receiver_name' => 'Sara'])->assertSessionHasErrors('photo', null, 'carrier');
        $this->post('/en/outbound/deliveries/'.$delivery->id.'/delivered', ['receiver_name' => 'Sara', 'photo' => UploadedFile::fake()->image('pod.jpg')])->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);
        $this->actingAs($this->buyer)->get('/en/orders/'.$order->id)->assertSee('https://track.example.test/TRK123');

        // Delivery admins cannot reassign ordinary vendor pickups.
        $this->actingAs($deliveryAdmin)->get('/en/pickups')->assertOk()->assertSee($delivery->number);

        // Cancelling a second order releases its reservations, cancels open picking and puts picked units back.
        $second = Order::create(['company_id' => $this->company->id, 'user_id' => $this->buyer->id, 'number' => 'ORD-CANCEL',
            'department' => 'Sales', 'delivery_address' => 'Riyadh', 'subtotal' => 0, 'total' => 0, 'tax' => 0, 'status' => 'approved']);
        $product = Product::where('sku', 'A')->firstOrFail();
        $product->update(['warehouse_quantity' => 4]);
        $item = $second->items()->create(['product_id' => $product->id, 'name' => 'Item A', 'price' => 1000, 'quantity' => 2, 'warehouse_quantity' => 2]);
        StockReservation::create(['order_item_id' => $item->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($warehouse)->post('/en/outbound/orders/'.$second->id.'/picking')->assertRedirect();
        $pick = PickingTask::where('order_id', $second->id)->firstOrFail();
        $this->put('/en/outbound/picking/'.$pick->id, ['action' => 'save', 'picked' => [$pick->lines->first()->id => 1]]);
        $this->assertSame(3, $product->fresh()->warehouse_quantity);
        $second->update(['status' => 'cancelled']);
        $this->assertSame('cancelled', $pick->fresh()->status);
        $this->assertSame(4, $product->fresh()->warehouse_quantity);
        $this->assertSame(0, StockReservation::where('order_item_id', $item->id)->where('status', 'reserved')->count());
    }
}
