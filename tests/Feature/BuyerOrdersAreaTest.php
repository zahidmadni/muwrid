<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerOrdersAreaTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $email, string $role): User
    {
        return app(WorkspaceService::class)->create([
            'name' => $role, 'company' => $email, 'email' => $email, 'password' => 'test-password',
        ], role: $role);
    }

    private function order(User $user, string $number): Order
    {
        return $user->company->orders()->create([
            'user_id' => $user->id, 'number' => $number, 'status' => 'pending', 'department' => 'Operations',
            'delivery_address' => 'Riyadh', 'subtotal' => 100, 'tax' => 15, 'total' => 115,
        ]);
    }

    public function test_buyer_stays_in_the_buyer_area_and_is_refused_admin_orders(): void
    {
        $buyer = $this->member('buyer@example.test', 'Buyer');
        $own = $this->order($buyer, 'OWN-1');
        $foreign = $this->order($this->member('other@example.test', 'Buyer'), 'FOREIGN-1');

        $this->actingAs($buyer)->get('/en/orders')->assertOk()->assertViewIs('dashboard.buyer-orders')
            ->assertSee('buyer-body')->assertDontSee('admin-body')->assertSee('OWN-1')->assertDontSee('FOREIGN-1');
        $this->get('/en/orders/'.$own->id)->assertOk()->assertViewIs('dashboard.buyer-order-details');
        $this->get('/en/orders/'.$foreign->id)->assertNotFound();

        foreach (['/en/order-fulfillment', '/en/order-fulfillment/'.$own->id, '/en/order-fulfillment/'.$foreign->id,
            '/en/order-fulfillment/export', '/en/order-fulfillment/activity', '/en/outbound/orders/'.$foreign->id.'/proforma',
            '/en/users', '/en/buyers', '/en/vendors', '/en/subscriptions'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch('/en/order-fulfillment/'.$foreign->id, ['status' => 'approved'])->assertForbidden();
        $this->patch('/en/order-fulfillment/bulk', ['ids' => [$foreign->id], 'status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $foreign->fresh()->status);
    }

    public function test_company_member_who_is_also_platform_admin_keeps_the_buyer_area_on_orders(): void
    {
        $owner = $this->member('owner@example.test', 'Owner');
        app(PlatformAccess::class)->grant($owner);
        $own = $this->order($owner, 'OWN-1');
        $foreign = $this->order($this->member('other@example.test', 'Buyer'), 'FOREIGN-1');

        $this->actingAs($owner)->get('/en/marketplace')->assertOk()->assertSee('href="'.route('orders').'"', false);
        $this->get('/en/orders')->assertOk()->assertViewIs('dashboard.buyer-orders')
            ->assertSee('buyer-body')->assertDontSee('admin-body')->assertSee('OWN-1')->assertDontSee('FOREIGN-1');
        $this->get('/en/orders/'.$own->id)->assertOk()->assertViewIs('dashboard.buyer-order-details')->assertDontSee('admin-body');
        $this->get('/en/orders/'.$foreign->id)->assertNotFound();

        // The admin menu still leads to every company's orders.
        $this->get('/en/dashboard')->assertOk()->assertSee('admin-body')->assertSee('href="'.route('admin.orders.index').'"', false);
        $this->get('/en/order-fulfillment')->assertOk()->assertViewIs('admin.orders.index')->assertSee('admin-body');
        $this->getJson('/en/order-fulfillment')->assertOk()->assertJsonPath('total', 2);
        $this->get('/en/order-fulfillment/'.$foreign->id)->assertOk();
    }

    public function test_platform_admin_without_a_company_still_gets_admin_orders(): void
    {
        $admin = User::factory()->create(['company_id' => null]);
        app(PlatformAccess::class)->grant($admin);

        $this->actingAs($admin)->get('/en/orders')->assertOk()->assertViewIs('admin.orders.index')->assertSee('admin-body');
    }
}
