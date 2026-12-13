<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\User;
use App\Services\BuyerOrderPricing;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProcurementRecordTest extends TestCase
{
    use RefreshDatabase;

    private function purchase(?int $slaMinutes = null): Order
    {
        config(['procurement.whatsapp.enabled' => false]);
        $this->travelTo(now()->setTime(10, 0));
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'ORDER-R',
            'department' => 'Sales', 'delivery_address' => 'Riyadh', 'subtotal' => 2000, 'total' => 2000, 'tax' => 0, 'status' => 'pending']);
        $vendor = User::factory()->create()->vendor()->create(['name_en' => 'Vendor', 'name_ar' => 'مورد', 'mobile' => '0500000001',
            'whatsapp' => '0500000009', 'address' => 'Olaya street', 'city' => 'Riyadh', 'latitude' => 24.7, 'longitude' => 46.6,
            'pickup_sla_minutes' => $slaMinutes]);
        $product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Item', 'sku' => 'SKU-PR', 'category' => 'Paper', 'unit' => 'box',
            'price' => 1250, 'vendor_cost' => 900, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
        DB::transaction(fn () => app(BuyerOrderPricing::class)->saveItems($order, [
            ['id' => $product->id, 'product' => ['name' => 'Item', 'basePrice' => 1250], 'quantity' => 3, 'promotion' => ['offers' => []]],
        ], $buyer));

        return $order;
    }

    public function test_record_gets_number_due_date_snapshot_and_status_follows_the_flow(): void
    {
        $order = $this->purchase();
        $task = Procurement::sole();
        $this->assertSame(sprintf('PR-%06d', $task->id), $task->number);
        $this->assertSame('requested', $task->status);
        $this->assertSame(now()->addDays(2)->toDateString(), $task->requested_fulfillment_date->toDateString());
        $this->assertSame(['Olaya street', '0500000001', 24.7], [$task->vendor_snapshot['address'], $task->vendor_snapshot['mobile'], $task->vendor_snapshot['latitude']]);
        $task->vendor->update(['address' => 'Moved away']);
        $this->assertSame('Olaya street', $task->fresh()->vendor_snapshot['address']);

        $owner = $task->vendor->account;
        $this->actingAs($owner)->post('/en/procurements/'.$task->id.'/proposals', ['quantities' => [$order->items()->sole()->id => 2]])->assertRedirect();
        $this->assertSame('change_requested', $task->fresh()->status);

        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $change = $task->changes()->sole();
        $this->actingAs($admin)->post('/en/order-fulfillment/sourcing-changes/'.$change->id.'/decision', ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('accepted', $task->fresh()->status);

        $page = $this->get('/en/order-fulfillment/'.$order->id)->assertOk();
        $page->assertSee($task->number)->assertSee(__('procurement-actions.record.title'))->assertSee(__('procurement-actions.status.accepted'))
            ->assertSee('Olaya street')->assertSee('SKU-PR')->assertSee('12.50')->assertSee('9.00');

        $this->patch('/en/order-fulfillment/sourcing/'.$task->id.'/due-date', ['requested_fulfillment_date' => now()->subDay()->toDateString()])
            ->assertSessionHasErrors('requested_fulfillment_date', null, 'due'.$task->id);
        $this->patch('/en/order-fulfillment/sourcing/'.$task->id.'/due-date', ['requested_fulfillment_date' => now()->addDays(5)->toDateString()])->assertRedirect();
        $this->assertSame(now()->addDays(5)->toDateString(), $task->fresh()->requested_fulfillment_date->toDateString());
        $this->assertSame('procurement.due_date', AdminAction::latest('id')->value('action'));
        $this->actingAs($owner)->patch('/en/order-fulfillment/sourcing/'.$task->id.'/due-date', ['requested_fulfillment_date' => now()->toDateString()])
            ->assertForbidden();

        $task->update(['fulfillment_status' => 'ready_for_pickup']);
        $this->assertSame('ready_for_pickup', $task->fresh()->status);
        $task->update(['fulfillment_status' => 'received']);
        $this->assertSame('received', $task->fresh()->status);
        $order->update(['status' => 'approved']);
        $order->update(['status' => 'processing']);
        $order->update(['status' => 'shipped']);
        $order->update(['status' => 'delivered']);
        $this->assertSame('closed', $task->fresh()->status);
    }

    public function test_sla_sets_due_date_and_cancelling_the_order_cancels_the_record(): void
    {
        $order = $this->purchase(3 * 24 * 60);
        $task = Procurement::sole();
        $this->assertSame(now()->addDays(3)->toDateString(), $task->requested_fulfillment_date->toDateString());
        $order->update(['status' => 'cancelled']);
        $this->assertSame('cancelled', $task->fresh()->status);
    }

    public function test_whatsapp_and_inbox_carry_request_details_without_customer_data(): void
    {
        $order = $this->purchase();
        $task = Procurement::sole();
        $second = Product::create(['vendor_id' => $task->vendor_id, 'name' => 'Pens', 'sku' => 'SKU-PN', 'category' => 'Paper', 'unit' => 'box',
            'price' => 500, 'description' => 'Pens', 'illustration' => 'box', 'color' => 'blue']);
        $order->items()->create(['product_id' => $second->id, 'name' => 'Pens', 'price' => 500, 'quantity' => 4]);
        \Illuminate\Support\Facades\Queue::fake();
        config(['procurement.whatsapp' => ['enabled' => true, 'phone_id' => '123', 'version' => 'v1.0', 'token' => 'fake',
            'new' => 'new_order', 'reminder' => 'reminder', 'language' => 'ar', 'parameters' => 'procurement_number,products,total_quantity,ready_by,link']]);
        \Illuminate\Support\Facades\Http::fake(['graph.facebook.com/*' => \Illuminate\Support\Facades\Http::response(['messages' => [['id' => 'wamid.9']]])]);
        $task->notices()->update(['state' => 'queued', 'retry_at' => now()]);
        app(\App\Services\ProcurementReminders::class)->process($task->id);

        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($task, $order) {
            $texts = array_column($request['template']['components'][0]['parameters'], 'text');
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return $texts[0] === $task->number && $texts[1] === 'Item (SKU-PR) × 3 +1 أخرى' && $texts[2] === '7'
                && $texts[4] === url('/ar/orders/'.$order->id) && count($texts) === 5
                && ! str_contains($body, 'Riyadh') && ! str_contains($body, $order->user->name) && ! str_contains($body, (string) $order->user->email);
        });

        config(['procurement.whatsapp.parameters' => 'order_number,unknown']);
        $this->assertSame([['type' => 'text', 'text' => 'ORDER-R']], app(\App\Services\ProcurementMessage::class)->parameters($task));

        $this->actingAs($task->vendor->account)->get('/en/notifications')->assertOk()
            ->assertSee($task->number)->assertSee('Item (SKU-PR) × 3 +1 more')->assertSee('7 units in total');
    }

    public function test_small_quantity_decreases_are_auto_approved_within_threshold(): void
    {
        $order = $this->purchase();
        $task = Procurement::sole();
        $item = $order->items()->sole();
        $item->update(['quantity' => 20]);
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $owner = $task->vendor->account;
        $propose = fn (array $data) => $this->actingAs($owner)->post('/en/procurements/'.$task->id.'/proposals', $data)->assertRedirect();

        // Off by default: the decrease waits for an admin.
        $propose(['quantities' => [$item->id => 19]]);
        $this->assertSame('pending', $task->changes()->latest('id')->first()->status);

        $this->actingAs($admin)->get('/en/procurement-reminders')->assertOk()->assertSee(__('procurement.qty_auto_approve'));
        $settings = collect((array) DB::table('procurement_settings')->find(1))->only(['interval_hours', 'max_reminders', 'escalate_after',
            'window_start', 'window_end', 'expiry_hours', 'max_retries', 'retry_minutes'])->all();
        $this->post('/en/procurement-reminders', $settings + ['qty_auto_approve' => 1, 'qty_auto_max_percent' => 10, 'qty_auto_max_units' => 0])->assertRedirect();

        $propose(['quantities' => [$item->id => 18]]);
        $change = $task->changes()->latest('id')->first();
        $this->assertSame(['approved', true, null], [$change->status, $change->auto_approved, $change->reviewed_by]);
        $this->assertSame(18, $item->fresh()->requestedQuantity());
        $this->assertSame('withdrawn', $task->changes()->where('proposed', '19')->value('status'));
        $this->assertSame(1, $admin->notifications()->where('data->event', 'auto_approved')->count());
        $this->assertDatabaseHas('admin_actions', ['action' => 'procurement.change_auto_approved']);
        $this->assertSame('approved', $owner->notifications()->where('data->event', 'approved')->first()?->data['event']);

        // Beyond 10% (18 → 15), increases, and cost changes still need an admin.
        $propose(['quantities' => [$item->id => 15]]);
        $this->assertSame('pending', $task->changes()->latest('id')->first()->status);
        $propose(['quantities' => [$item->id => 20]]);
        $this->assertSame('pending', $task->changes()->latest('id')->first()->status);
        $propose(['costs' => [$item->id => '5.00']]);
        $this->assertSame('pending', $task->changes()->latest('id')->first()->status);

        // A unit cap limits it further.
        DB::table('procurement_settings')->update(['qty_auto_max_units' => 1]);
        $propose(['quantities' => [$item->id => 16]]);
        $this->assertSame('pending', $task->changes()->latest('id')->first()->status);
        $propose(['quantities' => [$item->id => 17]]);
        $this->assertTrue($task->changes()->latest('id')->first()->auto_approved);

        $this->actingAs($admin)->get('/en/order-fulfillment/'.$order->id)->assertOk()->assertSee(__('procurement-actions.auto_approved'))
            ->assertSee(__('procurement-actions.auto_approved_note'));
        $this->get('/en/notifications')->assertOk()->assertSee(__('procurement-actions.notify.auto_approved'));
    }
}
