<?php

namespace Tests\Feature;

use App\Models\BuyerOrderDraft;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class BuyerOrderComposerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/orders/create';

    private function account(string $email, string $role = 'Buyer'): User
    {
        $account = app(WorkspaceService::class)->create([
            'name' => 'Buyer', 'company' => 'Workspace', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($account->company_id);
        $account->syncRoles([$role]);
        setPermissionsTeamId(null);

        return $account;
    }

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'name' => 'Supply Box', 'sku' => 'SUP-01', 'category' => 'Office', 'price' => 1000, 'vat_basis_points' => 1250,
            'description' => 'Office supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
            'stock_quantity' => 200, 'minimum_order' => 2,
        ]);
    }

    private function orderData(Product $product): array
    {
        return [
            'token' => Str::uuid()->toString(), 'step' => 2,
            'details' => [
                'department' => 'Operations', 'address' => 'Riyadh', 'priority' => 'high',
                'required_date' => today()->addDays(3)->toDateString(), 'notes' => 'Call reception',
            ],
            'lines' => [['id' => $product->id, 'quantity' => 3]],
        ];
    }

    public function test_buyer_saves_and_resumes_draft_then_submits_at_server_price_once_and_approver_reviews(): void
    {
        $buyer = $this->account('buyer@example.test');
        $other = $this->account('other@example.test');
        $product = $this->product();
        $data = $this->orderData($product);

        $this->actingAs($buyer)->getJson(self::URL.'/products?q=SUP-01')->assertOk()->assertJsonPath('products.0.id', $product->id);
        $this->putJson(self::URL.'/draft', $data)->assertOk()->assertJsonPath('saved', true);
        $this->assertDatabaseCount('orders', 0);
        $this->get(self::URL)->assertOk()->assertViewHas('config', fn (array $config) =>
            $config['token'] === $data['token'] && $config['step'] === 2 && $config['details']['address'] === 'Riyadh'
        );
        $this->actingAs($other)->get(self::URL)->assertOk()->assertViewHas('config', fn (array $config) =>
            ! $config['saved'] && $config['quote']['lines'] === []
        );
        $this->actingAs($buyer);
        $quote = $this->postJson(self::URL.'/quote', ['lines' => $data['lines']])->assertOk()
            ->assertJsonPath('totals', ['subtotal' => 3000, 'tax' => 375, 'total' => 3375]);
        $product->update(['price' => 1100]);
        $this->postJson(self::URL, $data + ['fingerprint' => $quote->json('fingerprint')])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);

        $quote = $this->postJson(self::URL.'/quote', ['lines' => $data['lines']])->assertOk();
        $payload = $data + ['fingerprint' => $quote->json('fingerprint'), 'total' => 1];
        $result = $this->postJson(self::URL, $payload)->assertOk();
        $order = Order::sole();
        $this->assertSame(3713, (int) $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertSame('high', $order->priority);
        $this->assertSame(1100, (int) $order->items()->sole()->price);
        $this->assertSame(0, BuyerOrderDraft::count());
        $this->postJson(self::URL, $payload)->assertOk()->assertJsonPath('url', $result->json('url'));
        $this->assertDatabaseCount('orders', 1);
        $this->get('/en/orders/'.$order->id)->assertOk()->assertViewIs('dashboard.buyer-order-details');
        $this->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertForbidden();

        setPermissionsTeamId($buyer->company_id);
        $manager = $buyer->company->users()->create(['name' => 'Reviewer', 'email' => 'reviewer@example.test', 'password' => 'test-password']);
        $manager->assignRole('Manager');
        setPermissionsTeamId(null);
        $this->actingAs($manager)->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $order->fresh()->status);
    }

    public function test_company_owner_uses_the_buyer_pages_and_can_still_approve(): void
    {
        $owner = $this->account('owner@example.test', 'Owner');
        $product = $this->product();
        $this->actingAs($owner);

        foreach (['en', 'ar'] as $locale) {
            $this->get('/'.$locale.'/marketplace')->assertOk()->assertViewIs('dashboard.buyer-marketplace');
            $this->get('/'.$locale.'/marketplace/products/'.$product->id)->assertOk()->assertViewIs('dashboard.buyer-marketplace');
            $this->get('/'.$locale.'/orders')->assertOk()->assertViewIs('dashboard.buyer-orders')
                ->assertViewHas('config', fn (array $config) => $config['newOrderUrl'] === route('buyer.orders.create'));
            $this->get('/'.$locale.'/orders/create')->assertOk()->assertViewIs('dashboard.buyer-order-create');
        }
        $this->postJson('/en/cart/'.$product->id, ['quantity' => 2])->assertOk();
        $this->putJson('/en/marketplace/products/'.$product->id.'/wishlist', ['saved' => true])->assertOk()->assertJsonPath('saved', true);

        $data = $this->orderData($product);
        $quote = $this->postJson(self::URL.'/quote', ['lines' => $data['lines']])->assertOk();
        $this->postJson(self::URL, $data + ['fingerprint' => $quote->json('fingerprint')])->assertOk();
        $order = Order::sole();
        $this->get('/en/orders/'.$order->id)->assertOk()->assertViewIs('dashboard.buyer-order-details')
            ->assertViewHas('config', fn (array $config) => $config['review']['url'] === route('orders.update', $order));
        $this->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $order->fresh()->status);
    }

    public function test_page_uses_the_admin_layout_without_buyer_picker_and_ignores_admin_only_fields(): void
    {
        $buyer = $this->account('buyer@example.test');
        $buyer->update(['mobile' => '0551234567']);
        $product = $this->product();
        foreach (['en', 'ar'] as $locale) {
            $this->actingAs($buyer)->get('/'.$locale.'/orders/create')->assertOk()
                ->assertViewHas('config', fn (array $config) => $config['details']['receiver_name'] === 'Buyer'
                    && $config['details']['receiver_mobile'] === '0551234567'
                    && $config['labels']['receiver_mobile'] === __('order-create.receiver_mobile', [], $locale)
                    && ! isset($config['urls']['buyers']));
        }

        $data = $this->orderData($product);
        $data['details'] += [
            'reference' => 'PO-77', 'receiver_name' => 'Front desk', 'receiver_mobile' => '055 123 4567',
            'warehouse_code' => 'MAIN', 'payment_type' => 'credit', 'delivery_charges' => '50', 'cod_amount' => '1',
        ];
        $data['lines'][0]['unit_price'] = '0.01';
        $quote = $this->postJson(self::URL.'/quote', ['lines' => $data['lines']])->assertOk();
        $this->postJson(self::URL, $data + ['fingerprint' => $quote->json('fingerprint')])->assertOk();

        $order = Order::sole();
        $this->assertSame(['PO-77', 'Front desk', '0551234567', 'buyer', $buyer->id], [
            $order->reference, $order->receiver_name, $order->receiver_mobile, $order->source, $order->created_by,
        ]);
        $this->assertSame(3375, (int) $order->total);
        $this->assertSame(0, (int) $order->delivery_charges);
        $this->assertNull($order->warehouse_id);
        $this->assertNull($order->payment_type);
        $this->assertSame(1000, (int) $order->items()->sole()->price);

        $again = $this->orderData($product);
        $again['details']['reference'] = 'po-77';
        $quote = $this->postJson(self::URL.'/quote', ['lines' => $again['lines']])->assertOk();
        $this->postJson(self::URL, $again + ['fingerprint' => $quote->json('fingerprint')])->assertUnprocessable()
            ->assertJsonValidationErrors('reference');
        $again['details'] = ['reference' => '', 'receiver_mobile' => 'call me'] + $again['details'];
        $this->postJson(self::URL, $again + ['fingerprint' => $quote->json('fingerprint')])->assertUnprocessable()
            ->assertJsonValidationErrors('receiver_mobile');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_buyer_can_generate_an_unused_reference(): void
    {
        $this->getJson(self::URL.'/reference')->assertUnauthorized();
        $buyer = $this->account('buyer@example.test');
        $manager = $this->account('manager@example.test', 'Manager');
        $this->actingAs($manager)->getJson(self::URL.'/reference')->assertForbidden();

        $this->actingAs($buyer)->get(self::URL)->assertOk()
            ->assertViewHas('config', fn (array $config) => $config['urls']['reference'] === route('buyer.orders.reference'));
        $reference = $this->getJson(self::URL.'/reference')->assertOk()->json('reference');
        $this->assertMatchesRegularExpression('/^REF-'.now()->format('ymd').'-[A-Z0-9]{5}$/', $reference);
        $this->assertFalse(Order::referenceTaken($reference));
    }

    public function test_buyer_excel_and_quantity_validation_uses_the_visible_catalogue(): void
    {
        $buyer = $this->account('buyer@example.test');
        $product = $this->product();
        $this->product(['sku' => 'HIDDEN', 'active' => false]);
        $this->actingAs($buyer)->get(self::URL.'/template')->assertDownload('order-products.xlsx');
        $this->getJson(self::URL.'/products?q=HIDDEN')->assertOk()->assertJsonCount(0, 'products');
        $this->postJson(self::URL.'/quote', ['lines' => [
            ['id' => $product->id, 'quantity' => 1],
        ]])->assertOk()->assertJsonPath('errors.'.$product->id, __('product-workflow.quantity_unavailable'));
        $this->postJson(self::URL.'/quote', ['lines' => array_fill(0, 2, ['id' => $product->id, 'quantity' => 2])])
            ->assertUnprocessable();
        $this->excel([['SUP-01', 3]])->assertOk()->assertJsonPath('lines.0', ['id' => $product->id, 'quantity' => 3]);
        $this->excel([['SUP-01', 3], ['SUP-01', 4]])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->excel([['SUP-01', 1]])->assertUnprocessable();
        $this->excel([['HIDDEN', 4]])->assertUnprocessable();
        $this->excel([['SUP-01', '2.5']])->assertUnprocessable();

        $manager = $this->account('manager@example.test', 'Manager');
        $this->actingAs($manager)->get(self::URL)->assertForbidden();
        $this->postJson(self::URL.'/quote', ['lines' => []])->assertForbidden();
    }

    private function excel(array $rows)
    {
        $file = CatalogueWorkbook::write(['Order' => [['sku', 'quantity'], ...$rows]]);
        try {
            return $this->post(self::URL.'/import', ['file' => new UploadedFile($file, 'order.xlsx', test: true)], [
                'Accept' => 'application/json',
            ]);
        } finally {
            unlink($file);
        }
    }
}
