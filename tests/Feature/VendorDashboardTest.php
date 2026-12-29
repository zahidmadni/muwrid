<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_accounts_without_a_company_skip_workspace_billing(): void
    {
        $owner = User::factory()->create();
        $vendor = $owner->vendor()->create(['name_en' => 'Supplier', 'name_ar' => 'مورد', 'mobile' => '0500000012']);
        $staff = User::factory()->create();
        $membership = $vendor->members()->make(['role' => 'staff']);
        $membership->account()->associate($staff);
        $membership->save();

        foreach ([$owner, $staff] as $user) {
            $this->actingAs($user)->get('/en/subscription')->assertRedirect('/en/dashboard');
            $this->get('/ar/subscription')->assertRedirect('/ar/dashboard');
            $this->get('/en/dashboard')->assertOk()->assertDontSee('/en/subscription', false);
            $this->post('/en/subscription/checkout')->assertForbidden();
            $this->post('/en/subscription/portal')->assertForbidden();
        }

        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $this->actingAs($buyer)->get('/en/subscription')->assertOk()->assertViewIs('dashboard.subscription');
    }

    public function test_vendor_sees_saved_cost_and_never_the_selling_price(): void
    {
        $owner = User::factory()->create();
        $vendor = $owner->vendor()->create(['name_en' => 'Supplier', 'name_ar' => 'مورد', 'mobile' => '0500000012']);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['number' => 'COST-1', 'company_id' => $company->id, 'user_id' => $buyer->id, 'department' => 'Sales',
            'delivery_address' => 'Riyadh', 'subtotal' => 91200, 'total' => 91200, 'tax' => 0]);
        $product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Paper', 'sku' => 'COST-SKU', 'category' => 'Paper',
            'unit' => 'box', 'price' => 22800, 'vendor_cost' => 6100, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
        $line = ['product_id' => $product->id, 'name' => 'Paper', 'quantity' => 4, 'price' => 22800];
        $costed = $order->items()->create($line + ['vendor_cost' => 5300, 'warehouse_quantity' => 1]);

        // The cost saved with the order counts, not the product's cost today, and only for units the vendor supplies.
        $this->actingAs($owner)->get('/en/orders/'.$order->id)->assertOk()->assertViewHas('total', 15900)
            ->assertSee('53.00')->assertSee('159.00')->assertDontSee('61.00')->assertDontSee('228.00');
        $costed->update(['procurement_quantity' => 2]);
        $this->get('/en/orders')->assertViewHas('value', 10600)->assertSee('106.00')->assertDontSee('without a cost price');
        $this->get('/en/orders/'.$order->id)->assertViewHas('total', 10600);

        // One line without a cost leaves the order total unset instead of falling back to the selling price.
        $order->items()->create($line);
        $this->get('/en/orders/'.$order->id)->assertViewHas('total', null)->assertSee('Not set')->assertDontSee('228.00')->assertDontSee('912.00');
        $this->get('/en/orders')->assertViewHas('value', 0)->assertSee('Not set')->assertSee('1 order without a cost price')
            ->assertDontSee('228.00')->assertDontSee('912.00');
        $this->assertStringContainsString('COST-1,2,,', $this->get('/en/orders?export=csv')->streamedContent());
        $this->get('/en/dashboard')->assertOk()->assertSee('Not set')->assertDontSee('912.00');

        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->getJson('/en/orders/'.$order->id)->assertOk()
            ->assertJsonPath('items.0.price', 22800)->assertJsonPath('items.0.total', 91200);
    }

    public function test_dashboard_only_counts_the_signed_in_vendors_lines(): void
    {
        $owner = User::factory()->create();
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $attributes = ['company_id' => $company->id, 'user_id' => $buyer->id, 'department' => 'Sales',
            'delivery_address' => 'Riyadh', 'subtotal' => 5000, 'total' => 5000, 'tax' => 0];
        $shared = Order::create(['number' => 'SHARED-1'] + $attributes);
        foreach ([$owner, User::factory()->create()] as $index => $user) {
            $vendor = $user->vendor()->create(['name_en' => "Vendor $index", 'name_ar' => "متجر $index", 'mobile' => "050000000$index"]);
            $product = Product::create(['vendor_id' => $vendor->id, 'name' => "Item $index", 'sku' => "SKU-$index",
                'category' => 'Paper', 'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
            $line = ['product_id' => $product->id, 'name' => $product->name, 'quantity' => 2, 'price' => 1000, 'discount_total' => 100, 'vendor_cost' => 700];
            $shared->items()->create($line);
            if ($index) {
                Order::create(['number' => 'PRIVATE-2'] + $attributes)->items()->create($line);
            }
        }

        $this->actingAs($owner)->get('/en/dashboard')->assertOk()
            ->assertSee('vendor-orders-subnav')->assertSee('Pending Acceptance')->assertDontSee('All Requests')
            ->assertSee('Item 0')->assertSee('SHARED-1')->assertDontSee('Item 1')->assertDontSee('PRIVATE-2')
            ->assertViewHas('products', 1)
            ->assertViewHas('initialData', function ($data) {
                $operations = $data['operations'];

                return $data['vendorDashboard']
                    && count($data['bestSellingProducts']) === 1
                    && $data['bestSellingProducts'][0]['sku'] === 'SKU-0'
                    && $data['bestSellingProducts'][0]['unitsSold'] === 2
                    && $data['bestSellingProducts'][0]['orderCount'] === 1
                    && $operations['metrics']['totalOrders'] === 1
                    && $operations['metrics']['monthOrders'] === 1
                    && array_sum(array_column($operations['days'], 'received')) === 1400;
            })
            ->assertViewHas('recent', fn ($recent) => $recent->first()->amount == 1400);
        $this->get('/ar/dashboard?days=7')->assertOk()->assertSee('متجر 0')->assertSee('بانتظار القبول')->assertViewHas('days', 7);

        $this->get('/en/vendor/orders')->assertRedirect('/en/orders');
        $this->get('/ar/vendor/orders/pending?q=SKU-0')->assertRedirect('/ar/orders?queue=pending&q=SKU-0');
        $this->get('/en/orders')->assertOk()->assertSee('SHARED-1')->assertSee('Item 0')
            ->assertSee('SKU-0')->assertDontSee('Item 1')->assertDontSee('PRIVATE-2')
            ->assertViewHas('value', 1400)
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->items->count() === 1);
        $this->get('/en/orders')->assertSee('href="'.route('orders.show', $shared).'"', false);
        $this->get('/en/orders/'.$shared->id)->assertOk()->assertViewIs('vendor-order-details')
            ->assertSee('SHARED-1')->assertSee('SKU-0')->assertDontSee('SKU-1')->assertDontSee('Item 1')
            ->assertViewHas('total', 1400)->assertSee('7.00')->assertSee('14.00')->assertDontSee('10.00')->assertDontSee('19.00')
            ->assertDontSee($buyer->email)->assertDontSee('50.00');
        $privateId = Order::where('number', 'PRIVATE-2')->value('id');
        $this->get('/en/orders/'.$privateId)->assertNotFound();
        $this->getJson('/ar/orders/'.$privateId.'?print=1')->assertNotFound();
        $this->get('/ar/orders/'.$shared->id)->assertOk()->assertSee('SKU-0')->assertDontSee('SKU-1');
        $this->get('/en/orders?sort=total&direction=asc&per_page=25')->assertOk()
            ->assertSee('vendor-order-dialog')->assertDontSee('/vendor/orders')->assertViewHas('orders', fn ($orders) => $orders->perPage() === 25);
        $export = $this->get('/en/orders?export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('SHARED-1,1,14.00', $export);
        $this->assertStringNotContainsString('PRIVATE-2', $export);
        $this->get('/en/orders?q=SKU-1')->assertOk()->assertDontSee('SHARED-1');
        $this->get('/ar/orders?status=pending&q=SKU-0')->assertOk()->assertSee('SHARED-1');
        $this->get('/en/orders?status=delivered')->assertOk()->assertDontSee('SHARED-1');
        $this->get('/en/orders?queue=pending')->assertOk()->assertSee('SHARED-1')->assertDontSee('PRIVATE-2');
        $this->get('/en/orders?queue=preparing')->assertOk()->assertDontSee('SHARED-1');
        $this->get('/en/orders?queue=changes')->assertOk()->assertSee('No order change requests');
        $this->get('/en/orders?queue=ready')->assertOk()->assertSee('No orders have been marked');
        $this->get('/en/orders?queue=unknown')->assertNotFound();
        foreach (['approved' => 'preparing', 'processing' => 'preparing', 'change_requested' => 'changes', 'ready_for_pickup' => 'ready', 'delivered' => 'history', 'cancelled' => 'history', 'rejected' => 'history'] as $status => $queue) {
            $shared->update(['status' => $status]);
            $this->get('/ar/orders?queue='.$queue.'&q=SKU-0')->assertOk()->assertSee('SHARED-1')->assertDontSee('Item 1');
            $this->get('/en/orders?queue=pending')->assertOk()->assertDontSee('SHARED-1');
        }
        $this->actingAs($buyer)->get('/en/vendor/orders')->assertForbidden();
        $this->get('/en/orders?queue=history')->assertForbidden();

        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->get('/en/orders')->assertOk()->assertViewIs('admin.orders.index');
        $this->get('/en/orders/'.$shared->id)->assertOk()->assertViewIs('admin.orders.show');
        $this->getJson('/en/orders')->assertOk()->assertJsonPath('total', 2);
    }
}
