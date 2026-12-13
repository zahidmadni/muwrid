<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BuyerOrderPricing;
use App\Services\PickupWorkflow;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockRoutingTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        config(['procurement.whatsapp.enabled' => false]);
        $this->company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $this->buyer = User::factory()->create(['company_id' => $this->company->id]);
    }

    private function vendor(string $name): Vendor
    {
        return User::factory()->create()->vendor()->create(['name_en' => $name, 'name_ar' => $name, 'mobile' => '050'.random_int(1000000, 9999999)]);
    }

    private function product(Vendor $vendor, string $sku, int $warehouse, int $vendorStock = 500): Product
    {
        return Product::create(['vendor_id' => $vendor->id, 'name' => "Item $sku", 'sku' => $sku, 'category' => 'Paper', 'unit' => 'box',
            'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue', 'stock_quantity' => $vendorStock, 'warehouse_quantity' => $warehouse]);
    }

    /** @param array<int, array{0: Product, 1: int}> $lines */
    private function order(string $number, array $lines): Order
    {
        $order = Order::create(['company_id' => $this->company->id, 'user_id' => $this->buyer->id, 'number' => $number,
            'department' => 'Sales', 'delivery_address' => 'Riyadh', 'subtotal' => 0, 'total' => 0, 'tax' => 0, 'status' => 'pending']);
        DB::transaction(fn () => app(BuyerOrderPricing::class)->saveItems($order, array_map(fn ($line) => [
            'id' => $line[0]->id, 'product' => ['name' => $line[0]->name, 'basePrice' => 1000], 'quantity' => $line[1], 'promotion' => ['offers' => []],
        ], $lines), $this->buyer));

        return $order;
    }

    public function test_warehouse_stock_is_reserved_first_and_only_the_shortfall_goes_to_vendors(): void
    {
        $stocked = $this->vendor('Stocked');
        $mixed = $this->vendor('Mixed');
        $a = $this->product($stocked, 'SKU-A', 5);
        $b = $this->product($mixed, 'SKU-B', 0);
        $c = $this->product($mixed, 'SKU-C', 10);
        $this->order('ORDER-EARLIER', [[$c, 8]]);
        $this->assertSame(0, Procurement::count(), '8 of 10 in the warehouse: nothing to ask the vendor');

        $order = $this->order('ORDER-SPLIT', [[$a, 3], [$b, 2], [$c, 4]]);
        $items = $order->items()->get()->keyBy('product_id');
        $this->assertSame([3, 0], [$items[$a->id]->warehouse_quantity, $items[$a->id]->requestedQuantity()]);
        $this->assertSame([0, 2], [$items[$b->id]->warehouse_quantity, $items[$b->id]->requestedQuantity()]);
        $this->assertSame([2, 2, 2], [$items[$c->id]->warehouse_quantity, $items[$c->id]->procurement_quantity, $items[$c->id]->requestedQuantity()]);
        $this->assertSame([8, 2], StockReservation::where('product_id', $c->id)->where('status', 'reserved')->orderBy('id')->pluck('quantity')->all());
        $this->assertSame([$mixed->id], $order->procurements()->pluck('vendor_id')->all(), 'A fully stocked line opens no request');

        // Vendors see only what they are asked for.
        $this->actingAs($stocked->account)->get('/en/orders/'.$order->id)->assertNotFound();
        $page = $this->actingAs($mixed->account)->get('/en/orders/'.$order->id)->assertOk();
        $page->assertViewHas('items', fn ($lines) => $lines->map->requestedQuantity()->values()->all() === [2, 2]);
        $this->assertSame([$items[$b->id]->id => 2, $items[$c->id]->id => 2], PickupWorkflow::remaining($order->items()->forVendor($mixed)->get(), collect()));
        $task = $order->procurements()->sole();
        $this->post('/en/procurements/'.$task->id.'/proposals', ['quantities' => [$items[$c->id]->id => 3]])->assertRedirect();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->post('/en/order-fulfillment/sourcing-changes/'.$task->changes()->sole()->id.'/decision', ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');

        $this->get('/en/order-fulfillment/'.$order->id)->assertOk()->assertSee(__('procurement-actions.split.title'))
            ->assertSee(__('procurement-actions.split.warehouse', ['count' => 3]))->assertSee(__('procurement-actions.split.vendor', ['count' => 2]));
        $this->getJson('/en/order-fulfillment/'.$order->id)->assertOk()->assertJsonPath('items.2.warehouse_quantity', 2)->assertJsonPath('items.2.vendor_quantity', 2);
        $this->get('/en/inventory')->assertOk()->assertSee(__('receiving.stock.warehouse'));

        $order->update(['status' => 'cancelled']);
        $this->assertSame(0, StockReservation::whereIn('order_item_id', $order->items()->select('id'))->where('status', 'reserved')->count());
        $this->assertSame(2, app(\App\Services\StockRouting::class)->available($c->fresh()), '10 held, 8 still reserved by the earlier order');
    }

    public function test_setting_off_sends_everything_to_vendors(): void
    {
        $vendor = $this->vendor('Vendor');
        $product = $this->product($vendor, 'SKU-X', 50);
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->get('/en/procurement-reminders')->assertOk()->assertSee(__('procurement.warehouse_first'));
        $settings = (array) DB::table('procurement_settings')->find(1);
        $this->post('/en/procurement-reminders', ['warehouse_first' => '0'] + collect($settings)->only(['interval_hours', 'max_reminders',
            'escalate_after', 'window_start', 'window_end', 'expiry_hours', 'max_retries', 'retry_minutes'])->all())->assertRedirect();
        $this->assertFalse((bool) DB::table('procurement_settings')->value('warehouse_first'));

        $order = $this->order('ORDER-VENDOR', [[$product, 4]]);
        $this->assertSame(0, StockReservation::count());
        $this->assertSame(4, $order->items()->sole()->requestedQuantity());
        $this->assertSame(1, $order->procurements()->count());
    }
}
