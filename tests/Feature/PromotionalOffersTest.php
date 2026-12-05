<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromotionalOffer;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\Promotions\PromotionPricing;
use App\Services\WorkspaceService;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionalOffersTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/catalog/promotional-offers';

    private function buyer(string $email): User
    {
        $user = app(WorkspaceService::class)->create([
            'name' => 'Buyer', 'company' => 'Workspace', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($user->company_id);
        $user->syncRoles(['Buyer']);
        setPermissionsTeamId(null);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function product(string $sku = 'PROMO-01'): Product
    {
        return Product::create([
            'name' => 'Supply box', 'sku' => $sku, 'category' => 'Packaging', 'price' => 1000,
            'description' => 'Supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
            'minimum_order' => 1, 'stock_quantity' => 20, 'vat_basis_points' => 1500,
        ]);
    }

    private function offer(Product $product): array
    {
        return [
            'type' => 'percentage', 'translations' => ['en' => ['name' => 'Summer supplies'], 'ar' => ['name' => 'مستلزمات الصيف']],
            'starts_at' => now()->subHour()->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String(),
            'show_badge' => true, 'targets' => ['mode' => 'selected', 'products' => [$product->id], 'categories' => [], 'brands' => [], 'excluded' => []],
            'audience' => ['mode' => 'all', 'companies' => [], 'groups' => []],
            'rules' => ['value' => 2000, 'stack' => false, 'exclude_promoted' => false],
            'priority' => 0, 'usage_limit' => null, 'buyer_limit' => null, 'step' => 4,
        ];
    }

    public function test_draft_lifecycle_preview_priority_and_scheduling(): void
    {
        $this->freezeTime();
        $product = $this->product();
        $data = $this->offer($product);
        $this->actingAs($this->buyer('blocked@example.test'))->postJson(self::URL, $data)->assertForbidden();
        $this->actingAs($this->admin())->get(self::URL)->assertOk()->assertSee('promotion-workspace');
        $this->postJson(self::URL.'/preview', $data)->assertOk()
            ->assertJsonPath('data.0.originalPrice', 1000)->assertJsonPath('data.0.promotionalPrice', 800);
        $draft = $this->postJson(self::URL, $data)->assertCreated()->assertJsonPath('status', 'draft')->json();
        $this->getJson(self::URL.'?status=draft')->assertOk()->assertJsonPath('counts.draft', 1);
        $this->postJson(self::URL.'/'.$draft['id'].'/activate', ['revision' => 1])->assertUnprocessable();
        $this->putJson(self::URL.'/'.$draft['id'], $data + ['revision' => 1, 'publish' => true])
            ->assertOk()->assertJsonPath('status', 'active');
        $this->postJson(self::URL, $data + ['publish' => true])->assertUnprocessable()->assertJsonValidationErrors('priority');
        $later = array_replace($data, [
            'priority' => 3, 'starts_at' => now()->addHour()->toIso8601String(),
            'ends_at' => now()->addHours(2)->toIso8601String(), 'publish' => true,
        ]);
        $id = $this->postJson(self::URL, $later)->assertCreated()->assertJsonPath('status', 'scheduled')->json('id');
        $this->travel(90)->minutes();
        $this->getJson(self::URL.'/'.$id)->assertJsonPath('status', 'active');
        $this->travel(60)->minutes();
        $this->getJson(self::URL.'/'.$id)->assertJsonPath('status', 'expired');
        $duplicate = $this->postJson(self::URL.'/'.$id.'/duplicate')->assertCreated()->json('id');
        $this->getJson(self::URL.'/'.$duplicate)->assertJsonPath('status', 'draft')->assertJsonPath('usage_count', 0);
        $this->deleteJson(self::URL.'/'.$duplicate, ['revision' => 1])->assertNoContent();
    }

    public function test_cart_checkout_is_workspace_scoped_and_revalidates_usage_before_order_commit(): void
    {
        $product = $this->product();
        $buyer = $this->buyer('eligible@example.test');
        $other = $this->buyer('other@example.test');
        $payload = array_replace($this->offer($product), [
            'type' => 'bogo', 'publish' => true, 'usage_limit' => 1, 'buyer_limit' => 1,
            'audience' => ['mode' => 'companies', 'companies' => [$buyer->company_id], 'groups' => []],
            'rules' => ['buy_qty' => 2, 'free_qty' => 1, 'stack' => false, 'exclude_promoted' => false],
        ]);
        $id = $this->actingAs($this->admin())->postJson(self::URL, $payload)->assertCreated()->json('id');

        $lines = ['lines' => [['id' => $product->id, 'quantity' => 3]]];
        $quoteUrl = '/en/orders/create/quote';
        $this->actingAs($other)->postJson($quoteUrl, $lines)->assertOk()->assertJsonPath('totals.total', 3450);
        $first = $this->actingAs($buyer)->postJson($quoteUrl, $lines)->assertOk()
            ->assertJsonPath('totals', ['subtotal' => 2000, 'tax' => 300, 'total' => 2300])
            ->assertJsonPath('lines.0.total', 2000)->json('fingerprint');
        $cart = $this->withSession(['cart' => [$product->id => 3]])->getJson('/en/cart')->assertOk()
            ->assertJsonPath('lines.0.promotion.discount', 1000)->json('fingerprint');
        $this->assertSame($first, $cart);

        $orderData = ['department' => 'Purchasing', 'delivery_address' => 'Riyadh', 'fingerprint' => $cart];
        $this->post('/en/orders', $orderData)->assertRedirect();
        $order = Order::sole();
        $item = $order->items()->sole();
        $this->assertSame(2000, $item->lineTotal());
        $this->assertSame(1000, $item->discount_total);
        $this->assertSame($id, $item->promotion_snapshot[0]['id']);
        $this->assertSame(1, PromotionalOffer::find($id)->usage_count);
        $this->assertDatabaseHas('promotional_offer_buyer_usage', ['offer_id' => $id, 'buyer_id' => $buyer->id, 'uses' => 1]);

        $this->withSession(['cart' => [$product->id => 3]])->postJson('/en/orders', $orderData)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        $this->postJson($quoteUrl, $lines)->assertOk()->assertJsonPath('totals.total', 3450);
    }

    public function test_priority_stacking_and_offer_caps_are_snapshotted_once_in_order_composer(): void
    {
        $product = $this->product();
        $buyer = $this->buyer('stacking@example.test');
        $base = $this->offer($product);
        $stackable = ['stack' => true, 'exclude_promoted' => false];
        $admin = $this->actingAs($this->admin());
        $first = $admin->postJson(self::URL, array_replace($base, [
            'publish' => true, 'priority' => 20, 'rules' => $stackable + ['value' => 5000, 'max_discount' => 300],
        ]))->assertCreated()->json('id');
        $second = $admin->postJson(self::URL, array_replace($base, [
            'publish' => true, 'priority' => 10, 'rules' => $stackable + ['value' => 2000],
        ]))->assertCreated()->json('id');
        $admin->postJson(self::URL, array_replace($base, [
            'publish' => true, 'priority' => 5, 'rules' => ['value' => 1000, 'stack' => true, 'exclude_promoted' => true],
        ]))->assertCreated();

        $this->actingAs($buyer);
        $lines = ['lines' => [['id' => $product->id, 'quantity' => 2]]];
        $quote = $this->postJson('/en/orders/create/quote', $lines)->assertOk()
            ->assertJsonPath('totals.subtotal', 1360)
            ->assertJsonPath('lines.0.promotion.offers.0.id', $first)
            ->assertJsonPath('lines.0.promotion.offers.1.id', $second)
            ->assertJsonCount(2, 'lines.0.promotion.offers')->json();
        $payload = $lines + ['token' => (string) Str::uuid(), 'fingerprint' => $quote['fingerprint'],
            'details' => ['department' => 'Purchasing', 'address' => 'Riyadh', 'priority' => 'normal']];
        $this->postJson('/en/orders/create', $payload)->assertOk();
        $this->postJson('/en/orders/create', $payload)->assertOk();
        $item = Order::sole()->items()->sole();
        $this->assertSame(640, $item->discount_total);
        $this->assertSame(1360, $item->lineTotal());
        $this->assertSame(1, PromotionalOffer::find($first)->usage_count);
        $this->assertSame(1, PromotionalOffer::find($second)->usage_count);
    }

    public function test_discount_rounding_minimums_and_types(): void
    {
        $this->assertSame(250, PromotionPricing::discount('percentage', ['value' => 2500], 999, 1, 999));
        $this->assertSame(200, PromotionPricing::discount('fixed', ['value' => 100], 1000, 2, 1000));
        $this->assertSame(200, PromotionPricing::discount('special', ['value' => 400], 1000, 2, 1000));
        $this->assertSame(0, PromotionPricing::discount('bulk', ['value' => 2000, 'min_qty' => 3], 1000, 2, 1000));
        $this->assertSame(200, PromotionPricing::discount('bulk', ['value' => 2000, 'min_qty' => 2], 1000, 2, 1000));
        $this->assertSame(0, PromotionPricing::discount('percentage', ['value' => 1000, 'min_order' => 2000], 1000, 1, 1500));
        $this->assertSame(133, PromotionPricing::discount('bogo', ['buy_qty' => 2, 'free_qty' => 1], 399, 3, 399));
    }
}
