<?php

namespace Tests\Feature;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\Product;
use App\Models\ProductApprovalSetting;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(string $email, string $role = 'Buyer'): User
    {
        $user = app(WorkspaceService::class)->create([
            'name' => 'Buyer', 'company' => 'Workspace', 'email' => $email, 'password' => 'test-password',
        ]);
        setPermissionsTeamId($user->company_id);
        $user->syncRoles([$role]);
        setPermissionsTeamId(null);

        return $user;
    }

    private function product(string $sku, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'name' => 'Supply box '.$sku, 'sku' => $sku, 'category' => 'Purchasing', 'price' => 1500,
            'description' => 'Supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
            'minimum_order' => 2, 'stock_quantity' => 12, 'vat_basis_points' => 1250,
        ]);
    }

    public function test_buyer_marketplace_filters_visible_catalogue_and_uses_workspace_sales(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $foreign = $this->buyer('foreign@example.test');
        $parent = CatalogCategory::create(['translations' => ['en' => ['name' => 'Packaging']], 'active' => true]);
        $child = CatalogCategory::create([
            'parent_id' => $parent->id, 'translations' => ['en' => ['name' => 'Cartons']], 'active' => true,
        ]);
        $brand = CatalogBrand::create(['translations' => ['en' => ['name' => 'Packlabs']], 'active' => true]);
        $current = $this->product('PACK-A', [
            'primary_category_id' => $parent->id, 'subcategory_id' => $child->id, 'brand_id' => $brand->id,
        ]);
        $older = $this->product('PACK-B', ['created_at' => now()->subDays(31), 'price' => 1000]);
        $hidden = $this->product('PACK-HIDDEN', ['brand_id' => $brand->id, 'active' => false]);

        $this->actingAs($buyer)->getJson('/en/marketplace?q=Packlabs&category_id='.$parent->id)
            ->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('products.0.id', $current->id)
            ->assertJsonPath('products.0.vat', 1250)->assertJsonMissingPath('products.0.vendor_cost');
        $this->getJson('/en/marketplace?q=Cartons&category_id='.$child->id)
            ->assertOk()->assertJsonPath('pagination.total', 1);
        $this->getJson('/en/marketplace?q=PACK&collection=new')->assertOk()->assertJsonPath('pagination.total', 1);
        $this->getJson('/en/marketplace?q=PACK&sort=price_low&min=9&max=15')->assertOk()
            ->assertJsonPath('products.0.id', $older->id)->assertJsonPath('products.1.id', $current->id);
        $this->getJson('/en/marketplace?min=20&max=10')->assertUnprocessable();

        foreach ([[$buyer, $current], [$foreign, $older]] as [$owner, $product]) {
            $order = $owner->company->orders()->create([
                'user_id' => $owner->id, 'number' => 'ORDER-'.$product->sku, 'department' => 'Purchasing',
                'status' => 'delivered', 'delivery_address' => 'Riyadh', 'subtotal' => 1500, 'tax' => 188, 'total' => 1688,
            ]);
            $order->items()->create(['product_id' => $product->id, 'quantity' => 2, 'price' => 1500, 'name' => $product->name]);
        }
        $this->getJson('/en/marketplace?collection=best')->assertOk()
            ->assertJsonPath('pagination.total', 1)->assertJsonPath('products.0.id', $current->id);
        $this->get('/en/marketplace/products/'.$current->id)->assertOk()
            ->assertViewHas('config', fn (array $config) => $config['product']['id'] === $current->id
                && $config['product']['description'] === $current->description);
        $this->get('/en/marketplace/products/'.$hidden->id)->assertNotFound();
        $this->get('/ar/marketplace')->assertOk()->assertViewIs('dashboard.buyer-marketplace')->assertSee('dir="rtl"', false);
    }

    public function test_product_details_return_catalog_packaging_and_cart_checks_stale_values(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $product = $this->product('CARTON-01', [
            'units_per_carton' => 6, 'minimum_order' => 4, 'stock_quantity' => 12,
            'gallery_ids' => [15, 21], 'weight_kg' => 2.5, 'image_path' => 'products/pack.webp',
            'unit' => 'Box of 24 bottles · 250 ml per bottle',
        ]);
        $related = $this->product('CARTON-02');
        ProductApprovalSetting::current()->fill(['require_stock' => true])->save();

        $this->actingAs($buyer)->get('/en/marketplace/products/'.$product->id)->assertOk()
            ->assertViewHas('config', fn (array $config) => $config['product']['packs'] === ['each' => 1, 'carton' => 6]
                && $config['product']['bottlesPerBox'] === 24
                && $config['product']['gallery']->take(2)->all() === [
                    route('catalogue.image', ['product' => $product->id, 'image' => 15]),
                    route('catalogue.image', ['product' => $product->id, 'image' => 21]),
                ]
                && $config['related']->first()['id'] === $related->id);

        $cart = '/en/cart/'.$product->id;
        $selection = ['quantity' => 1, 'pack' => 'carton', 'pack_size' => 6, 'unit_price' => 1500, 'vat_rate' => 1250];
        foreach (['pack_size' => 5, 'unit_price' => 1, 'vat_rate' => 0, 'quantity' => 3] as $field => $value) {
            $this->postJson($cart, array_replace($selection, [$field => $value]))
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->getJson('/en/cart')->assertOk()->assertJsonPath('count', 0);
        $this->postJson($cart, $selection)->assertOk()->assertJsonPath('count', 6)
            ->assertJsonPath('lines.0.quantity', 6)
            ->assertJsonPath('totals', ['subtotal' => 9000, 'tax' => 1125, 'total' => 10125]);
    }

    public function test_product_wishlist_persists_per_buyer(): void
    {
        $first = $this->buyer('first@example.test');
        $second = $this->buyer('second@example.test');
        $product = $this->product('WISH-01');
        $url = '/en/marketplace/products/'.$product->id;

        $this->actingAs($first)->putJson($url.'/wishlist', ['saved' => true])->assertOk()->assertJsonPath('saved', true);
        $this->putJson($url.'/wishlist', ['saved' => true])->assertOk();
        $this->assertDatabaseCount('buyer_product_wishlist', 1);
        $this->get($url)->assertViewHas('config', fn (array $config) => $config['product']['wishlisted'] === true);
        $this->actingAs($second)->get($url)->assertViewHas('config', fn (array $config) => $config['product']['wishlisted'] === false);
        $this->actingAs($first)->putJson($url.'/wishlist', ['saved' => false])->assertOk()->assertJsonPath('saved', false);
        $this->assertDatabaseCount('buyer_product_wishlist', 0);
    }

    public function test_buyer_ajax_cart_reuses_session_quantities_prices_and_checkout(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $product = $this->product('PACK-A');
        $hidden = $this->product('HIDDEN', ['active' => false]);
        ProductApprovalSetting::current()->fill(['require_stock' => true])->save();
        $endpoint = '/en/cart/'.$product->id;

        $this->actingAs($buyer)->postJson($endpoint, ['quantity' => 1])->assertUnprocessable();
        $this->postJson('/en/cart/'.$hidden->id, ['quantity' => 2])->assertNotFound();
        $this->postJson($endpoint, ['quantity' => 2, 'price' => 1])->assertOk()
            ->assertJsonPath('count', 2)->assertJsonPath('totals', ['subtotal' => 3000, 'tax' => 375, 'total' => 3375]);
        $this->patchJson($endpoint, ['quantity' => 13])->assertUnprocessable();
        $this->patchJson($endpoint, ['quantity' => 3])->assertOk()->assertJsonPath('count', 3);
        $this->getJson('/en/cart')->assertOk()->assertJsonPath('lines.0.quantity', 3);
        $this->get('/en/cart')->assertOk()->assertSee($product->name)->assertViewIs('dashboard.cart');
        $product->delete();
        $this->getJson('/en/cart')->assertOk()->assertJsonPath('lines.0.product', null);
        $this->patchJson($endpoint, ['quantity' => 0])->assertOk()->assertJsonPath('count', 0)->assertJsonCount(0, 'lines');

        $viewer = $this->buyer('viewer@example.test', 'Viewer');
        $this->actingAs($viewer)->postJson('/en/cart/'.$hidden->id, ['quantity' => 2])->assertForbidden();
    }

    public function test_buyer_can_remove_selected_cart_lines_and_clear_the_cart(): void
    {
        $buyer = $this->buyer('basket@example.test');
        $first = $this->product('BASKET-A');
        $second = $this->product('BASKET-B');

        $this->actingAs($buyer)->postJson('/en/cart/'.$first->id, ['quantity' => 2])->assertOk();
        $this->postJson('/en/cart/'.$second->id, ['quantity' => 3])->assertOk();
        $this->deleteJson('/en/cart', ['ids' => [$first->id], 'clear' => true])->assertUnprocessable();
        $this->getJson('/en/cart')->assertJsonPath('count', 5);
        $this->deleteJson('/en/cart', ['ids' => [$second->id]])->assertOk()
            ->assertJsonPath('count', 2)->assertJsonPath('lines.0.id', $first->id)
            ->assertJsonPath('totals', ['subtotal' => 3000, 'tax' => 375, 'total' => 3375]);
        $this->get('/en/cart')->assertOk()->assertSee($first->name)->assertDontSee($second->name);
        $this->deleteJson('/en/cart', ['clear' => true])->assertOk()
            ->assertJsonPath('count', 0)->assertJsonPath('totals.total', 0)->assertJsonCount(0, 'lines');

        $viewer = $this->buyer('no-purchase@example.test', 'Viewer');
        $this->actingAs($viewer)->deleteJson('/en/cart', ['clear' => true])->assertForbidden();
    }
}
