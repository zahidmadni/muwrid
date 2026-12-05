<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerOrderDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(string $email): User
    {
        $buyer = app(WorkspaceService::class)->create([
            'name' => 'Order Buyer', 'company' => 'Buyer Workspace', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($buyer->company_id);
        $buyer->syncRoles(['Buyer']);
        setPermissionsTeamId(null);

        return $buyer;
    }

    private function order(User $buyer, string $status): Order
    {
        return $buyer->company->orders()->create([
            'user_id' => $buyer->id, 'number' => 'DETAIL-'.$buyer->id.'-'.$status, 'status' => $status,
            'department' => 'Purchasing', 'delivery_address' => 'Riyadh', 'notes' => 'Use loading door two.',
            'subtotal' => 1000, 'tax' => 150, 'total' => 1150,
        ]);
    }

    public function test_buyer_details_use_order_snapshots_and_audited_timestamps(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $order = $this->order($buyer, 'delivered');
        $product = Product::create([
            'name' => 'Catalogue name', 'sku' => 'OFFICE-01', 'category' => 'Office', 'price' => 800,
            'description' => 'Office supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
        ]);
        config(['filesystems.disks.r2.url' => 'https://cdn.example.test']);
        $filename = '12345678-1234-4234-9234-123456789abc.png';
        $photo = ProductImage::create([
            'product_id' => $product->id, 'uploaded_by' => $buyer->id,
            'path' => 'r2:products/'.$filename, 'mime' => 'image/png',
        ]);
        $product->update(['gallery_ids' => [$photo->id]]);
        $order->items()->create(['product_id' => $product->id, 'name' => 'Ordered name', 'quantity' => 2, 'price' => 500]);

        $approved = now()->subHours(4)->startOfSecond();
        AdminAction::create([
            'actor_id' => $buyer->id, 'subject_type' => $order->getMorphClass(), 'subject_id' => $order->id,
            'action' => 'order.status_updated', 'description' => 'Internal text',
            'changes' => ['before' => 'pending', 'after' => 'approved'], 'created_at' => $approved,
        ]);

        $response = $this->actingAs($buyer)->get('/en/orders/'.$order->id)->assertOk()->assertViewIs('dashboard.buyer-order-details');
        $details = $response->viewData('config')['order'];
        $this->assertSame('https://cdn.example.test/products/thumb/'.$filename, $details['items'][0]['image']);
        $timeline = collect($details['timeline'])->keyBy('status');
        $this->assertSame('current', $timeline['delivered']['state']);
        $this->assertNull($timeline['delivered']['date']);
        $this->assertSame($approved->toIso8601String(), $timeline['approved']['date']['iso']);
        $this->assertNull($timeline['shipped']['date']);
        $this->assertSame('Order Buyer', $details['approval']['reviewer']);
        $this->assertTrue($details['canTrack']);
        $this->assertSame(['Ordered name', 'OFFICE-01', 500, 1000], [
            $details['items'][0]['name'], $details['items'][0]['sku'],
            $details['items'][0]['unitPrice'], $details['items'][0]['total'],
        ]);
        $response->assertDontSee('Internal text');
        $this->get('/ar/orders/'.$order->id)->assertOk()->assertSee('dir="rtl"', false);
        $this->actingAs($this->buyer('other@example.test'))->get('/en/orders/'.$order->id)->assertNotFound();
    }

    public function test_buyer_details_show_approval_actions_only_to_authorized_pending_reviewers(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $pending = $this->order($buyer, 'pending');
        $rejected = $this->order($buyer, 'rejected');
        $url = '/en/orders/'.$pending->id;

        $this->actingAs($buyer)->get($url)->assertOk()
            ->assertViewHas('config', fn (array $config) => $config['review'] === null);
        $this->patch($url, ['status' => 'approved'])->assertForbidden();

        setPermissionsTeamId($buyer->company_id);
        $buyer->givePermissionTo('approve orders');
        setPermissionsTeamId(null);
        $this->get($url)->assertOk()->assertViewHas('config', fn (array $config) => $config['review'] !== null);

        $response = $this->get('/en/orders/'.$rejected->id)->assertOk();
        $this->assertNull($response->viewData('config')['review']);
        $this->assertSame(['placed', 'pending', 'rejected'], array_column($response->viewData('config')['order']['timeline'], 'status'));
    }
}
