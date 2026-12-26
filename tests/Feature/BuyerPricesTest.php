<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromotionalOffer;
use App\Models\User;
use App\Services\BuyerPrices;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BuyerPricesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Staff Admin']);
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function buyer(string $email): User
    {
        $user = app(WorkspaceService::class)->create(['name' => 'Buyer', 'company' => 'Company', 'email' => $email, 'password' => 'test-password'], role: 'Buyer');

        return $user;
    }

    private function product(string $sku, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'name' => 'Supply '.$sku, 'sku' => $sku, 'category' => 'Purchasing', 'price' => 4000, 'vendor_cost' => 2500,
            'description' => 'Supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
            'minimum_order' => 1, 'stock_quantity' => 50, 'vat_basis_points' => 1500,
        ]);
    }

    private function list(User $buyer, Product ...$products): void
    {
        $this->actingAs($buyer);
        foreach ($products as $product) {
            $this->putJson('/en/my-list/'.$product->id)->assertOk();
        }
    }

    private function price(User $buyer, Product $product): string
    {
        return '/en/buyers/'.$buyer->id.'/my-list/'.$product->id.'/price';
    }

    public function test_customer_page_previews_five_products_and_links_to_the_full_list(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $products = array_map(fn ($n) => $this->product('LIST-'.$n), range(1, 7));
        $this->list($buyer, ...$products);

        $this->actingAs($this->admin());
        foreach (['en' => 'My List', 'ar' => 'قائمتي'] as $locale => $title) {
            $this->get('/'.$locale.'/buyers/'.$buyer->id)->assertOk()
                ->assertViewHas('myList', fn ($list) => $list['total'] === 7 && $list['products']->pluck('sku')->all() === ['LIST-7', 'LIST-6', 'LIST-5', 'LIST-4', 'LIST-3'])
                ->assertSeeInOrder([$title, 'LIST-7', 'id="buyer-rfqs"'], false)
                ->assertSee(route('admin.buyers.my-list', ['siteLocale' => $locale, 'buyer' => $buyer->id]), false);
            $this->get('/'.$locale.'/buyers/'.$buyer->id.'/my-list')->assertOk()
                ->assertViewHas('config', fn ($config) => count($config['rows']) === 7 && $config['rows'][0]['cost'] === 2500 && $config['canEdit']);
        }
        $this->actingAs($buyer)->get('/en/buyers/'.$buyer->id.'/my-list')->assertForbidden();
        $this->putJson($this->price($buyer, $products[0]), ['price' => '30'])->assertForbidden();
    }

    public function test_price_floor_and_changes_are_logged_once(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $product = $this->product('FLOOR');
        $other = $this->product('OTHER');
        $this->list($buyer, $product);
        $admin = $this->admin();
        $url = $this->price($buyer, $product);

        $this->actingAs($admin)->putJson($url, ['price' => '24.99'])->assertUnprocessable()->assertJsonValidationErrors('price');
        foreach (['0', '-1', 'abc', '30.005'] as $bad) {
            $this->putJson($url, ['price' => $bad])->assertUnprocessable();
        }
        $this->putJson($url, [])->assertUnprocessable();
        $this->putJson($this->price($buyer, $other), ['price' => '30'])->assertNotFound();
        $this->putJson($url, ['price' => null])->assertOk()->assertJsonPath('changed', false);
        $this->assertSame(0, AdminAction::where('action', 'user.price_changed')->count());

        $this->putJson($url, ['price' => '25.00'])->assertOk()->assertJson(['agreed' => 2500, 'changed' => true]);
        $this->putJson($url, ['price' => '25'])->assertOk()->assertJsonPath('changed', false);
        $this->putJson($url, ['price' => '32.5'])->assertOk();
        $this->putJson($url, ['price' => null])->assertOk()->assertJson(['agreed' => null, 'changed' => true]);

        $log = AdminAction::where('action', 'user.price_changed')->orderBy('id')->get();
        $this->assertSame([[null, 2500], [2500, 3250], [3250, null]], $log->map(fn ($entry) => [$entry->changes['before']['price'], $entry->changes['after']['price']])->all());
        $this->assertTrue($log->every(fn ($entry) => $entry->actor_id === $admin->id && $entry->subject_id === $buyer->id && $entry->changes['product']['id'] === $product->id));
        $this->get('/en/buyers/activity?type=price')->assertOk()->assertSee('Staff Admin')->assertSee('FLOOR')
            ->assertSee('SAR 40.00 (normal price) → SAR 25.00')->assertSee('SAR 25.00 → SAR 32.50')->assertSee('SAR 32.50 → SAR 40.00 (normal price)');
        $this->get('/ar/buyers/activity?type=price')->assertOk()->assertSee('تغيير سعر موارد');
        $this->get('/en/buyers/'.$buyer->id)->assertOk()->assertSee('Muwrid price changed');
    }

    public function test_the_buyer_sees_and_orders_at_the_price_everywhere_and_others_do_not(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $stranger = $this->buyer('stranger@example.test');
        $product = $this->product('DEAL');
        $cheap = $this->product('CHEAP', ['price' => 3500]);
        $this->list($buyer, $product);
        PromotionalOffer::create([
            'type' => 'percentage', 'translations' => ['en' => ['name' => 'Ten off']],
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'published_at' => now(), 'enabled' => true, 'show_badge' => true,
            'targets' => ['mode' => 'selected', 'products' => [$product->id], 'categories' => [], 'brands' => [], 'excluded' => []],
            'audience' => ['mode' => 'all'], 'rules' => ['value' => 1000, 'stack' => false, 'exclude_promoted' => false], 'priority' => 0,
        ]);
        $this->actingAs($this->admin())->putJson($this->price($buyer, $product), ['price' => '30'])->assertOk();
        $this->getJson('/en/order-fulfillment/import/products?q=DEAL&buyer_id='.$buyer->id)->assertOk()->assertJsonPath('0.price', '30.00');
        $this->getJson('/en/order-fulfillment/import/products?skus[]=DEAL&buyer_id='.$stranger->id)->assertOk()->assertJsonPath('0.price', '40.00');

        $this->actingAs($buyer);
        $listing = $this->getJson('/en/marketplace?q=DEAL')->assertOk()->assertJsonPath('products.0.price', 3000)
            ->assertJsonPath('products.0.basePrice', 3000)->assertJsonPath('products.0.promotion', null);
        $this->assertStringNotContainsString('cost', $listing->getContent());
        $this->getJson('/en/marketplace?sort=price_low')->assertJsonPath('products.0.id', $product->id)->assertJsonPath('products.1.id', $cheap->id);
        $this->getJson('/en/marketplace?sort=price_high')->assertJsonPath('products.0.id', $cheap->id);
        $this->getJson('/en/marketplace?min=29&max=31')->assertJsonPath('pagination.total', 1)->assertJsonPath('products.0.id', $product->id);
        $this->getJson('/en/marketplace?min=36&max=40')->assertJsonPath('pagination.total', 0);
        $this->get('/en/marketplace/products/'.$product->id)->assertOk()->assertViewHas('config', fn ($config) => $config['product']['price'] === 3000);
        $this->get('/en/my-list')->assertOk()->assertViewHas('config', fn ($config) => $config['listPage']['rows'][0]['price'] === 3000)->assertDontSee('vendor_cost');
        $this->getJson('/en/orders/create/products?q=DEAL')->assertOk()->assertJsonPath('products.0.price', 3000);
        $add = ['quantity' => 2, 'pack' => 'each', 'pack_size' => 1, 'vat_rate' => 1500];
        $this->postJson('/en/cart/'.$product->id, $add + ['unit_price' => 4000])->assertUnprocessable();
        $cart = $this->postJson('/en/cart/'.$product->id, $add + ['unit_price' => 3000])->assertOk()
            ->assertJsonPath('totals', ['subtotal' => 6000, 'tax' => 900, 'total' => 6900]);

        // Removing the product from My List keeps the agreed price.
        $this->deleteJson('/en/my-list', ['ids' => [$product->id]])->assertOk();
        $this->post('/en/orders', ['department' => 'Purchasing', 'delivery_address' => 'Riyadh', 'fingerprint' => $cart->json('fingerprint')])->assertRedirect();
        $order = Order::sole();
        $this->assertSame([6900, 3000, 0], [(int) $order->total, (int) $order->items->sole()->price, (int) $order->items->sole()->discount_total]);

        $lines = [['id' => $product->id, 'quantity' => 1]];
        $quote = $this->postJson('/en/orders/create/quote', ['lines' => $lines])->assertOk()->assertJsonPath('totals.subtotal', 3000);
        $this->putPrice($buyer, $product, '31');
        $this->actingAs($buyer)->postJson('/en/orders/create', ['token' => (string) Str::uuid(), 'lines' => $lines, 'fingerprint' => $quote->json('fingerprint'),
            'details' => ['department' => 'Purchasing', 'address' => 'Riyadh', 'priority' => 'normal']])->assertUnprocessable();
        $this->assertSame(3000, (int) $order->items()->sole()->price);
        $this->assertSame(4000, $product->fresh()->price);

        $this->actingAs($stranger)->getJson('/en/marketplace?q=DEAL')->assertJsonPath('products.0.price', 3600)->assertJsonPath('products.0.basePrice', 4000);
    }

    public function test_a_price_below_a_raised_vendor_cost_is_not_used(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $product = $this->product('RAISED');
        $this->list($buyer, $product);
        $this->putPrice($buyer, $product, '26');
        $this->assertSame([$product->id => 2600], app(BuyerPrices::class)->for($buyer));

        $product->update(['vendor_cost' => 3000]);
        $this->get('/en/buyers/'.$buyer->id.'/my-list')->assertViewHas('config', fn ($config) => $config['rows'][0]['unused'] && $config['rows'][0]['agreed'] === 2600);
        $this->actingAs($buyer)->getJson('/en/marketplace?q=RAISED')->assertJsonPath('products.0.price', 4000);
        $this->deleteJson('/en/my-list', ['ids' => [$product->id]])->assertOk();
        $this->putPrice($buyer, $product, '30');
        $this->actingAs($buyer)->getJson('/en/marketplace?q=RAISED')->assertJsonPath('products.0.price', 3000);
    }

    public function test_bulk_rules_skip_products_below_vendor_cost_and_log_each_change(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $normal = $this->product('NORMAL');
        $tight = $this->product('TIGHT', ['vendor_cost' => 3900]);
        $free = $this->product('FREE', ['vendor_cost' => null, 'price' => 1001]);
        $other = $this->product('OTHER');
        $this->list($buyer, $normal, $tight, $free);
        $admin = $this->admin();
        $url = '/en/buyers/'.$buyer->id.'/my-list/prices';
        $ids = [$normal->id, $tight->id, $free->id];
        $prices = fn () => app(BuyerPrices::class)->all($buyer);
        $logs = fn () => AdminAction::where('action', 'user.price_changed')->count();
        $rule = fn (string $rule, ?string $value = null, bool $preview = false, ?array $only = null) => $this->patchJson($url, ['ids' => $only ?? $ids, 'rule' => $rule, 'value' => $value, 'preview' => $preview]);
        $this->actingAs($admin);

        $expected = ['changed' => [$normal->id => 3600, $free->id => 901], 'unchanged' => 0, 'skipped' => [['id' => $tight->id, 'reason' => 'below_cost']]];
        $rule('percent_off', '10', true)->assertOk()->assertExactJson($expected);
        $this->assertSame([[], 0], [$prices(), $logs()]);
        $rule('percent_off', '10')->assertOk()->assertExactJson($expected);
        $this->assertEquals([$normal->id => 3600, $free->id => 901], $prices());
        $rule('percent_off', '10')->assertOk()->assertJsonPath('unchanged', 2)->assertJsonPath('changed', []);
        $this->assertSame(2, $logs());

        // A skipped product keeps the price it had.
        $this->putPrice($buyer, $tight, '39.50');
        $rule('amount_off', '10.01')->assertOk()->assertJsonPath('skipped', [['id' => $tight->id, 'reason' => 'below_cost'], ['id' => $free->id, 'reason' => 'out_of_range']]);
        $this->assertEquals([$normal->id => 2999, $tight->id => 3950, $free->id => 901], $prices());
        $rule('cost_percent', '12.5')->assertOk()->assertJsonPath('skipped', [['id' => $free->id, 'reason' => 'no_cost']]);
        $this->assertEquals([$normal->id => 2813, $tight->id => 4388, $free->id => 901], $prices());
        $rule('percent_on', '5')->assertOk();
        $this->assertEquals([$normal->id => 4200, $tight->id => 4200, $free->id => 1051], $prices());
        $rule('amount_on', '1')->assertOk();
        $this->assertEquals([$normal->id => 4100, $tight->id => 4100, $free->id => 1101], $prices());
        $rule('fixed', '40', only: [$normal->id, $other->id])->assertOk()->assertJsonPath('skipped', [['id' => $other->id, 'reason' => 'unavailable']]);
        $this->assertEquals([$normal->id => 4000, $tight->id => 4100, $free->id => 1101], $prices());

        $before = $logs();
        $rule('revert', only: [$normal->id])->assertOk()->assertJsonPath('changed', [$normal->id => null]);
        $rule('revert')->assertOk()->assertJsonPath('unchanged', 1)->assertJsonPath('skipped', []);
        $this->assertSame([[], $before + 3], [$prices(), $logs()]);
        $last = AdminAction::where('action', 'user.price_changed')->latest('id')->first();
        $this->assertSame([$admin->id, $buyer->id, 1101, null], [$last->actor_id, $last->subject_id, $last->changes['before']['price'], $last->changes['after']['price']]);

        foreach ([['percent_off', '100'], ['percent_off', '0'], ['amount_on', 'abc'], ['fixed', '1.005'], ['fixed', null], ['cost_percent', '1001'], ['unknown', '5']] as [$name, $value]) {
            $rule($name, $value)->assertUnprocessable();
        }
        $rule('fixed', '40', only: [])->assertUnprocessable();
        $this->assertSame([], $prices());
        $this->actingAs($buyer);
        $rule('fixed', '40')->assertForbidden();
    }

    public function test_staff_without_vendor_cost_access_cannot_price_from_it(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $product = $this->product('HIDDEN');
        $this->list($buyer, $product);
        $role = Role::create(['name' => 'Pricing desk', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
        $role->givePermissionTo('admin.access', 'admin.users', 'catalogue.selling-price');
        $staff = User::factory()->create();
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $staff->assignRole($role);
        setPermissionsTeamId($previous);
        $this->actingAs($staff);

        $this->get('/en/buyers/'.$buyer->id.'/my-list')->assertOk()
            ->assertViewHas('config', fn ($config) => ! in_array('cost_percent', $config['rules'], true) && ! array_key_exists('cost', $config['rows'][0]));
        $this->patchJson('/en/buyers/'.$buyer->id.'/my-list/prices', ['ids' => [$product->id], 'rule' => 'cost_percent', 'value' => '0'])->assertUnprocessable();
        $this->patchJson('/en/buyers/'.$buyer->id.'/my-list/prices', ['ids' => [$product->id], 'rule' => 'percent_off', 'value' => '10'])->assertOk()->assertJsonPath('changed', [$product->id => 3600]);
    }

    private function putPrice(User $buyer, Product $product, string $price): void
    {
        $this->actingAs(User::where('name', 'Staff Admin')->first() ?? $this->admin())->putJson($this->price($buyer, $product), ['price' => $price])->assertOk();
    }
}
