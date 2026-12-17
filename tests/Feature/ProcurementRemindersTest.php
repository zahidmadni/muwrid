<?php

namespace Tests\Feature;

use App\Jobs\SendProcurementNotice;
use App\Models\Company;
use App\Models\Order;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\User;
use App\Services\BuyerOrderPricing;
use App\Services\PlatformAccess;
use App\Services\ProcurementReminders;
use Database\Seeders\ProcurementDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProcurementRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function purchase(int $count = 1): Order
    {
        $this->freezeSecond();
        Http::preventStrayRequests();
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'ORDER-1',
            'department' => 'Sales', 'delivery_address' => 'Riyadh', 'subtotal' => 2000, 'total' => 2000, 'tax' => 0, 'status' => 'pending']);
        $lines = [];
        foreach (range(1, $count) as $i) {
            $vendor = User::factory()->create()->vendor()->create(['name_en' => "Vendor $i", 'name_ar' => "مورد $i", 'mobile' => "050000000$i", 'whatsapp' => "050000000$i"]);
            $product = Product::create(['vendor_id' => $vendor->id, 'name' => "Item $i", 'sku' => "SKU-$i",
                'category' => 'Paper', 'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
            $lines[] = ['id' => $product->id, 'product' => ['name' => $product->name, 'basePrice' => 1000], 'quantity' => 2, 'promotion' => ['offers' => []]];
        }
        DB::transaction(fn () => app(BuyerOrderPricing::class)->saveItems($order, $lines, $buyer));

        return $order;
    }

    public function test_vendor_response_stops_only_its_own_reminders(): void
    {
        config(['procurement.whatsapp.enabled' => false]);
        $order = $this->purchase(2);
        $service = app(ProcurementReminders::class);
        $service->start($order);
        [$first,$second] = Procurement::orderBy('id')->get();
        $this->assertDatabaseCount('procurement_notices', 2);
        $this->travel(359)->minutes();
        $this->artisan('procurement:tick')->assertSuccessful();
        $this->assertDatabaseCount('procurement_notices', 2);
        $this->travel(1)->minute();
        $service->tick();
        $service->tick();
        $this->assertDatabaseCount('procurement_notices', 4);
        $this->actingAs($first->vendor->account)->get('/en/notifications')->assertOk()->assertSee('ORDER-1')->assertSee('Reminder #1')
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 1 && $tasks->first()->notices->count() === 2);
        $this->post('/en/notifications/'.$second->id.'/acknowledge')->assertNotFound();
        $this->post('/en/notifications/'.$first->id.'/acknowledge')->assertRedirect();
        $this->travel(6)->hours();
        $service->tick();
        $this->assertSame(1, $first->fresh()->reminders);
        $this->assertSame(2, $second->fresh()->reminders);
        $order->update(['status' => 'cancelled']);
        $this->assertSame('cancelled', $second->fresh()->reason);
        $this->assertSame('acknowledged', $first->fresh()->reason);
    }

    public function test_window_escalation_limit_expiry_and_admin_controls(): void
    {
        config(['procurement.whatsapp.enabled' => false]);
        // now() is in the app time zone: the 06:00 window opens three hours later.
        $this->travelTo(now()->setTime(3, 0));
        $task = $this->purchase()->procurements()->firstOrFail();
        $this->actingAs($task->vendor->account)->get('/en/procurement-reminders')->assertForbidden();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->get('/en/procurement-reminders')->assertOk()->assertSee('Vendor 1');
        $this->post('/en/procurement-reminders', [
            'interval_hours' => 1, 'max_reminders' => 1, 'escalate_after' => 1, 'window_start' => '06:00', 'window_end' => '22:00',
            'expiry_hours' => 10, 'max_retries' => 1, 'retry_minutes' => 2,
        ])->assertSessionHasNoErrors();
        $service = app(ProcurementReminders::class);
        $this->travel(2)->hours();
        $service->tick();
        $this->assertSame(0, $task->fresh()->reminders);
        $this->travel(1)->hour();
        $service->tick();
        $this->assertNotNull($task->fresh()->escalated_at);
        $this->get('/en/notifications')->assertOk()->assertSee('ORDER-1')->assertSee('Procurement escalations')
            ->assertSee('data-icon="bell"', false)->assertSee('Notifications (1)');
        $this->get('/ar/procurement-reminders')->assertOk()->assertSee('تم التصعيد');
        $this->travel(3)->hours();
        $service->tick();
        $this->assertSame(1, $task->fresh()->reminders);
        $this->travel(4)->hours();
        $service->tick();
        $this->assertSame('expired', $task->fresh()->reason);
    }

    private function whatsapp(): void
    {
        Queue::fake();
        config(['procurement.whatsapp' => ['enabled' => true, 'phone_id' => '123', 'version' => 'v1.0', 'token' => 'fake',
            'new' => 'new_order', 'reminder' => 'reminder', 'language' => 'ar', 'secret' => 'test-secret']]);
    }

    public function test_delivery_retry_and_signed_failure_receipts(): void
    {
        $this->whatsapp();
        Http::fake(['graph.facebook.com/*' => Http::sequence()->push([], 503)->push(['messages' => [['id' => 'wamid.1']]])]);
        $task = $this->purchase()->procurements()->firstOrFail();
        Queue::assertPushed(SendProcurementNotice::class);
        $service = app(ProcurementReminders::class);
        $service->tick();
        $service->tick();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('procurement_attempts', ['error' => 'http_503']);
        $this->travel(5)->minutes();
        $service->tick();
        $this->assertDatabaseHas('procurement_attempts', ['state' => 'accepted']);
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.1', 'status' => 'failed', 'errors' => [['code' => 123]]]]]]]]]]);
        $this->postJson('/whatsapp/webhook', [])->assertForbidden();
        $this->call('POST', '/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'test-secret')], $body)->assertOk();
        $this->assertDatabaseHas('procurement_attempts', ['error' => 'provider_123']);
        $this->assertDatabaseHas('procurement_notices', ['state' => 'retry']);
        $this->actingAs($task->vendor->account)->post('/en/notifications/'.$task->id.'/acknowledge')->assertRedirect();
        $this->travel(12)->hours();
        $service->tick();
        Http::assertSentCount(2);
        $this->assertDatabaseCount('procurement_notices', 1);
    }

    public function test_reassignment_and_retry_limit(): void
    {
        $this->whatsapp();
        Http::fake(['graph.facebook.com/*' => Http::response([], 429)]);
        DB::table('procurement_settings')->update(['max_retries' => 1]);
        $task = $this->purchase()->procurements()->firstOrFail();
        $service = app(ProcurementReminders::class);
        $service->tick();
        $this->travel(5)->minutes();
        $service->tick();
        $this->travel(20)->minutes();
        $service->tick();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('procurement_notices', ['state' => 'failed']);
        $new = User::factory()->create()->vendor()->create(['name_en' => 'Next', 'name_ar' => 'التالي', 'mobile' => '0500000003']);
        Product::where('vendor_id', $task->vendor_id)->update(['vendor_id' => $new->id]);
        $service->tick();
        $this->assertSame('reassigned', $task->fresh()->reason);
        $this->assertDatabaseHas('procurements', ['vendor_id' => $new->id, 'closed_at' => null]);
    }

    public function test_admin_reassignment_and_expiry_prevent_queued_delivery(): void
    {
        $this->whatsapp();
        Http::fake();
        [$first,$second] = $this->purchase(2)->procurements()->orderBy('id')->get();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->post('/en/procurement-reminders/'.$first->id.'/close', ['reason' => 'reassigned'])->assertRedirect();
        $this->assertSame($admin->id, $first->fresh()->closed_by);
        $this->travel(48)->hours();
        foreach ([$first, $second] as $task) {
            (new SendProcurementNotice($task->id))->handle(app(ProcurementReminders::class));
        }
        $this->assertSame('reassigned', $first->fresh()->reason);
        $this->assertSame('expired', $second->fresh()->reason);
        Http::assertNothingSent();
        $this->assertDatabaseMissing('procurement_notices', ['state' => 'queued']);
    }

    public function test_overnight_window_and_missing_recipient_keep_app_notices_available(): void
    {
        $this->whatsapp();
        Http::fake();
        $this->travelTo(now()->setTime(15, 0));
        DB::table('procurement_settings')->update(['window_start' => '22:00', 'window_end' => '06:00']);
        $task = $this->purchase()->procurements()->firstOrFail();
        $task->vendor->update(['whatsapp' => null]);
        $service = app(ProcurementReminders::class);
        $service->tick();
        $this->assertDatabaseHas('procurement_attempts', ['error' => 'missing_configuration_or_recipient']);
        $this->travel(6)->hours();
        $service->tick();
        $this->assertSame(0, $task->fresh()->reminders);
        $this->travel(1)->hour();
        $service->tick();
        $this->assertSame(1, $task->fresh()->reminders);
        $this->actingAs($task->vendor->account)->get('/ar/notifications')->assertOk()->assertSee('ORDER-1');
        Http::assertNothingSent();
    }

    public function test_demo_orders_are_repeatable_and_do_not_send_whatsapp(): void
    {
        $this->whatsapp();
        Http::fake();
        $owner = User::factory()->create();
        $owner->vendor()->create(['name_en' => 'Demo', 'name_ar' => 'تجريبي', 'mobile' => '0500000001', 'whatsapp' => '0500000001']);
        $this->seed(ProcurementDemoSeeder::class);
        $this->seed(ProcurementDemoSeeder::class);
        $this->assertDatabaseCount('orders', 10);
        $this->assertDatabaseCount('procurement_notices', 23);
        $this->actingAs($owner)->get('/en/notifications')->assertOk()->assertSee('DEMO-PO-');
        $this->get('/en/notifications?filter=open')->assertOk()->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 3);
        $this->get('/en/notifications?filter=closed&q=-10')->assertOk()->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 1);
        $this->get('/en/orders?queue=ready')->assertOk()->assertSee('DEMO-PO-');
        $this->travel(6)->hours();
        app(ProcurementReminders::class)->tick();
        Http::assertNothingSent();
        $this->assertDatabaseMissing('procurement_notices', ['state' => 'queued']);
    }

    public function test_shared_inbox_uses_authenticated_recipient_and_role(): void
    {
        $order = $this->purchase();
        $buyer = $order->user;
        $other = User::factory()->create(['company_id' => $buyer->company_id]);
        foreach ([$buyer, $other] as $recipient) {
            $recipient->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'personal',
                'data' => ['message' => 'Only user #'.$recipient->id.'!'],
            ]);
        }
        $this->get('/en/notifications')->assertRedirect();
        $this->actingAs($buyer)->get('/en/notifications?user_id='.$other->id.'&role=admin')
            ->assertOk()->assertSee('data-icon="bell"', false)->assertSee('Notifications (1)')->assertSee('Only user #'.$buyer->id.'!')->assertDontSee('Only user #'.$other->id.'!')
            ->assertDontSee('Procurement escalations')->assertDontSee('ORDER-1');
        $this->post('/en/notifications/'.$other->notifications()->first()->id.'/read')->assertNotFound();
        $this->post('/en/notifications/'.$buyer->notifications()->first()->id.'/read')->assertRedirect();
        $this->assertSame(0, $buyer->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
        $this->get('/ar/vendor/notifications')->assertRedirect('/ar/notifications');
        $vendor = $order->procurements()->first()->vendor;
        $this->actingAs($vendor->account)->get('/en/notifications')
            ->assertOk()->assertSee('ORDER-1')->assertDontSee('Only user #')
            ->assertSee('data-icon="bell"', false)->assertSee('Notifications (1)')
            ->assertSee('action="'.route('admin.catalogue.products').'"', false)
            ->assertDontSee('workspace-cart-link')->assertDontSee('buyer-credit-toggle');
        $vendor->update(['status' => 'suspended']);
        $this->actingAs($vendor->account->fresh())->get('/en/notifications')->assertForbidden();
    }
}
