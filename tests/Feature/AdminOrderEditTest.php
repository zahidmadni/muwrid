<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Order;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Vendor;
use App\Services\OutboundFulfilment;
use App\Services\PlatformAccess;
use App\Services\ProcurementReminders;
use App\Services\StockRouting;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminOrderEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $buyer;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        config(['procurement.whatsapp.enabled' => false]);
        $this->buyer = app(WorkspaceService::class)->create(['company' => 'Buyer Co', 'name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'SecurePass123']);
        $this->company = $this->buyer->company;
        $this->admin = User::factory()->create();
        app(PlatformAccess::class)->grant($this->admin);
    }

    private function vendor(string $name): Vendor
    {
        return User::factory()->create()->vendor()->create(['name_en' => $name, 'name_ar' => $name, 'mobile' => '0501112233']);
    }

    private function product(string $sku, ?Vendor $vendor = null, array $attributes = []): Product
    {
        return Product::create($attributes + ['vendor_id' => $vendor?->id, 'name' => "Item $sku", 'sku' => $sku, 'category' => 'Paper', 'unit' => 'box',
            'price' => 1000, 'vat_basis_points' => 1500, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue', 'stock_quantity' => 100, 'minimum_order' => 1]);
    }

    /** @param list<array{0: Product, 1: int, 2?: int}> $lines product, quantity, discount */
    private function order(array $lines, string $status = 'pending', array $attributes = []): Order
    {
        $subtotal = array_sum(array_map(fn ($line) => 1000 * $line[1] - ($line[2] ?? 0), $lines));
        $order = Order::create($attributes + ['company_id' => $this->company->id, 'user_id' => $this->buyer->id, 'number' => 'ORD-'.uniqid(), 'department' => 'Sales',
            'delivery_address' => 'Riyadh', 'subtotal' => $subtotal, 'tax' => intdiv($subtotal * 15, 100), 'total' => $subtotal + intdiv($subtotal * 15, 100), 'status' => 'pending']);
        foreach ($lines as $line) {
            $order->items()->create(['product_id' => $line[0]->id, 'name' => $line[0]->name, 'quantity' => $line[1], 'price' => 1000, 'discount_total' => $line[2] ?? 0]);
        }
        app(StockRouting::class)->route($order);
        app(ProcurementReminders::class)->start($order);
        if ($status !== 'pending') {
            $order->update(['status' => $status]);
        }

        return $order->fresh();
    }

    private function form(Order $order): array
    {
        $edit = $this->actingAs($this->admin)->getJson('/en/order-fulfillment/'.$order->id)->assertOk()->json('edit');

        return ['version' => $edit['version'], 'fields' => $edit['fields'], 'lines' => array_map(fn ($line) => [
            'id' => $line['id'], 'sku' => $line['sku'], 'quantity' => $line['quantity'], 'unit_price' => $line['price'],
        ], $edit['lines'])];
    }

    private function save(Order $order, array $form): TestResponse
    {
        return $this->actingAs($this->admin)->putJson('/en/order-fulfillment/'.$order->id, $form);
    }

    public function test_only_order_staff_can_edit_and_only_before_shipment(): void
    {
        $order = $this->order([[$this->product('A'), 2]]);
        $form = $this->form($order);
        $staff = function (string $role) {
            $user = User::factory()->create();
            setPermissionsTeamId(PlatformAccess::TEAM_ID);
            $user->assignRole(Role::where(['name' => $role, 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
            setPermissionsTeamId(null);

            return $user->fresh();
        };
        $url = '/en/order-fulfillment/'.$order->id;
        $this->actingAs($this->buyer)->putJson($url, $form)->assertForbidden();
        foreach (['Finance', 'Delivery Admin'] as $role) {
            $this->actingAs($user = $staff($role))->putJson($url, $form)->assertForbidden();
            $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('edit', null);
        }
        $form['fields']['notes'] = 'Ring the bell';
        $this->actingAs($staff('Procurement Admin'))->putJson($url, $form)->assertOk()->assertJsonPath('changed', true);
        $this->assertSame('Ring the bell', $order->fresh()->notes);

        foreach (['approved', 'processing'] as $status) {
            $order->update(['status' => $status]);
            $form = $this->form($order);
            $form['fields']['notes'] = $status;
            $this->save($order, $form)->assertOk();
        }
        foreach (['shipped', 'delivered', 'cancelled', 'rejected'] as $status) {
            Order::whereKey($order->id)->update(['status' => $status]);
            $this->getJson($url)->assertOk()->assertJsonPath('edit', null);
            $this->save($order, $form)->assertUnprocessable()->assertJsonValidationErrors('order');
        }
        $this->assertSame('processing', $order->fresh()->notes);
    }

    public function test_details_are_saved_logged_and_never_move_an_unchanged_total(): void
    {
        $order = $this->order([[$this->product('A'), 2]], attributes: ['delivery_charges' => 0]);
        // A total worked out under older rules is kept when no product changes.
        $order->update(['tax' => 290, 'total' => 2290]);
        $form = $this->form($order);
        $this->save($order, $form)->assertOk()->assertJsonPath('changed', false);
        $form['fields'] = ['delivery_address' => 'Jeddah', 'receiver_mobile' => '0501234567', 'payment_type' => 'credit', 'payment_within_days' => '30', 'delivery_charges' => '25'] + $form['fields'];
        $this->save($order, ['check' => true] + $form)->assertOk()->assertExactJson(['errors' => []]);
        $this->assertSame('Riyadh', $order->fresh()->delivery_address);
        $this->save($order, $form)->assertOk();
        $fresh = $order->fresh();
        $this->assertSame(['Jeddah', 'credit', 2000, 290, 4790], [$fresh->delivery_address, $fresh->payment_type, (int) $fresh->subtotal, (int) $fresh->tax, (int) $fresh->total]);
        $this->assertSame(1, AdminAction::where('action', 'order.edited')->count());
        $this->getJson('/en/order-fulfillment/'.$order->id)->assertJsonPath('history.0.edits.0', 'Receiver mobile: — → 0501234567');
        $this->get('/en/order-fulfillment/activity?type=edited')->assertOk()->assertSee('Delivery address: Riyadh → Jeddah');
        $this->get('/ar/order-fulfillment/activity?type=edited')->assertOk()->assertSee('عنوان التوصيل');

        // The popup was filled before that save, so it can't overwrite it.
        $this->save($order, $form)->assertUnprocessable()->assertJsonValidationErrors('order');

        $form = $this->form($order);
        $form['fields']['payment_within_days'] = '';
        $form['lines'][0]['quantity'] = 'x';
        $this->save($order, $form)->assertUnprocessable()->assertJsonStructure(['errors' => [0 => ['payment_within_days', 'quantity']]]);
    }

    public function test_products_quantities_and_prices_recalculate_totals_stock_and_vendor_requests(): void
    {
        [$first, $second] = [$this->vendor('First'), $this->vendor('Second')];
        $a = $this->product('A', $first, ['warehouse_quantity' => 5, 'vendor_cost' => 600]);
        $b = $this->product('B', $first, ['vendor_cost' => 600]);
        $c = $this->product('C', $second, ['vendor_cost' => 700]);
        $order = $this->order([[$a, 4, 400], [$b, 1]], 'approved');
        $this->assertSame([$first->id], Procurement::pluck('vendor_id')->all());

        $form = $this->form($order);
        $form['lines'][0]['quantity'] = '8';
        $form['lines'][1] = ['id' => null, 'sku' => 'c', 'quantity' => '2', 'unit_price' => '6.99'];
        $this->save($order, $form)->assertUnprocessable()->assertJsonPath('errors.1.unit_price', 'Can’t be lower than the vendor cost (SAR 7.00).');
        $form['lines'][1]['unit_price'] = '10.00';
        $this->save($order, $form)->assertOk();

        // 8 × 10 less twice the old discount, plus 2 × 10, and 15% VAT.
        $fresh = $order->fresh('items');
        $this->assertSame([9200, 1380, 10580], [(int) $fresh->subtotal, (int) $fresh->tax, (int) $fresh->total]);
        $this->assertSame([$a->id, $c->id], $fresh->items->pluck('product_id')->all());
        $this->assertSame([800, 5, 3], [$fresh->items[0]->discount_total, (int) $fresh->items[0]->warehouse_quantity, $fresh->items[0]->requestedQuantity()]);
        $this->assertSame(5, (int) StockReservation::where('status', 'reserved')->sum('quantity'));
        $this->assertSame(700, (int) $fresh->items[1]->vendor_cost);
        $this->assertSame([$first->id, $second->id], Procurement::orderBy('vendor_id')->pluck('vendor_id')->all());
        $this->assertSame('order_changed', $first->account->notifications()->first()->data['event']);
        $this->assertSame('assigned', $second->account->notifications()->first()->data['event']);

        // Enough warehouse stock now covers what is left of A, and C is gone: neither vendor has anything to supply.
        $form = $this->form($order);
        $form['lines'] = [['quantity' => '3'] + $form['lines'][0]];
        $this->save($order, $form)->assertOk();
        $this->assertSame(['cancelled', 'cancelled'], Procurement::pluck('status')->all());
        $this->assertSame(3, (int) StockReservation::where('status', 'reserved')->sum('quantity'));

        // Needing the vendor again reopens its request.
        $form = $this->form($order);
        $form['lines'][0]['quantity'] = '9';
        $this->save($order, $form)->assertOk();
        $this->assertSame('requested', Procurement::where('vendor_id', $first->id)->value('status'));
    }

    public function test_picking_fixes_products_but_not_prices_or_the_address(): void
    {
        $order = $this->order([[$this->product('A', attributes: ['warehouse_quantity' => 5]), 2]], 'approved');
        app(OutboundFulfilment::class)->createPicking($order, $this->admin);
        $form = $this->form($order);
        $more = $form;
        $more['lines'][0]['quantity'] = '3';
        $this->save($order, $more)->assertUnprocessable()->assertJsonValidationErrors('order');
        $form['lines'][0]['unit_price'] = '12.50';
        $form['fields']['delivery_address'] = 'Dammam';
        $this->save($order, $form)->assertOk();
        $this->assertSame([2875, 'Dammam'], [(int) $order->fresh()->total, $order->fresh()->delivery_address]);
        $this->assertSame(2, (int) StockReservation::where('status', 'reserved')->sum('quantity'));
    }
}
