<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerOrderListingTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(string $email): User
    {
        $owner = app(WorkspaceService::class)->create([
            'name' => 'Buyer Owner', 'company' => 'Buying Company', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($owner->company_id);
        $owner->syncRoles(['Buyer']);
        setPermissionsTeamId(null);

        return $owner;
    }

    private function order(User $buyer, array $attributes): Order
    {
        return $buyer->company->orders()->create($attributes + [
            'user_id' => $buyer->id, 'status' => 'pending', 'department' => 'Operations',
            'delivery_address' => 'Riyadh', 'subtotal' => 100, 'tax' => 15, 'total' => 115,
            'created_at' => '2026-12-05 23:59:00',
        ]);
    }

    public function test_buyer_listing_scopes_results_summaries_and_export_to_workspace(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $otherBuyer = $this->buyer('other@example.test');
        $pending = $this->order($buyer, ['number' => 'BUY-001', 'total' => 3500]);
        $approved = $this->order($buyer, ['number' => 'BUY-002', 'total' => 2500, 'status' => 'approved']);
        $this->order($buyer, ['number' => 'BUY-003', 'total' => 9500, 'department' => 'Finance']);
        $foreign = $this->order($otherBuyer, ['number' => 'BUY-004', 'total' => 7500]);

        $this->actingAs($buyer)->getJson('/en/orders?department=Operations&status=pending&to=2026-12-05')
            ->assertOk()
            ->assertJsonPath('summary.all', ['count' => 2, 'amount' => 6000])
            ->assertJsonPath('summary.pending.count', 1)
            ->assertJsonPath('summary.approved.count', 1)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('orders.0.id', $pending->id)
            ->assertJsonMissing(['id' => $foreign->id]);
        $this->getJson('/en/orders?sort=amount&direction=asc&q=BUY-00&payment=unrecorded')
            ->assertOk()->assertJsonPath('orders.0.id', $approved->id)
            ->assertJsonPath('pagination.total', 3);

        $export = $this->get('/en/orders?department=Operations&status=pending&export=csv');
        $export->assertOk()->assertDownload('orders-'.now()->toDateString().'.csv');
        $this->assertStringContainsString('BUY-001', $export->streamedContent());
        $this->assertStringNotContainsString('BUY-002', $export->streamedContent());
        $this->assertStringNotContainsString('BUY-004', $export->streamedContent());
        $this->get('/en/orders/'.$foreign->id)->assertNotFound();
        $this->patch('/en/orders/'.$pending->id, ['status' => 'approved'])->assertForbidden();
    }

    public function test_buyer_listing_paginates_and_validates_filters(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        foreach (range(1, 11) as $index) {
            $this->order($buyer, ['number' => sprintf('PAGE-%02d', $index)]);
        }

        $this->actingAs($buyer)->getJson('/en/orders?sort=number&direction=asc&per_page=10&page=2')
            ->assertOk()->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.number', 'PAGE-11')
            ->assertJsonPath('pagination.total', 11)->assertJsonPath('pagination.last_page', 2);
        $this->getJson('/en/orders?from=2026-12-06&to=2026-12-05')->assertUnprocessable();
        $this->getJson('/en/orders?sort=invalid')->assertUnprocessable();
        $this->getJson('/en/orders?q=%25')->assertOk()->assertJsonCount(0, 'orders');
        $this->getJson('/en/orders?q=&status=')->assertOk()->assertJsonPath('filters.q', '')->assertJsonPath('filters.status', '');
        $this->get('/ar/orders')->assertOk()->assertSee('buyer-orders-config')->assertSee('dir="rtl"', false)
            ->assertSee(__('buyer-orders.loading'));
    }
}
