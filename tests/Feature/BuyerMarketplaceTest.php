<?php

namespace Tests\Feature;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\Product;
use App\Models\ProductApprovalSetting;
use App\Models\PromotionalOffer;
use App\Models\User;
use App\Services\WorkspaceService;
use App\Services\ProductCatalogue\ProductTags;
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

    public function test_marketplace_filters_combine_and_offer_only_choices_in_use(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $category = fn (string $name, array $extra = []) => CatalogCategory::create($extra + [
            'translations' => ['en' => ['name' => $name], 'ar' => ['name' => 'ع '.$name]], 'active' => true,
        ]);
        $brand = fn (string $name) => CatalogBrand::create(['translations' => ['en' => ['name' => $name]], 'active' => true]);
        $packaging = $category('Packaging');
        $cartons = $category('Cartons', ['parent_id' => $packaging->id]);
        $drinks = $category('Drinks');
        $category('Unused');
        [$packlabs, $baja, $unused] = [$brand('Packlabs'), $brand('Baja'), $brand('Unused')];
        $carton = $this->product('F-CARTON', ['subcategory_id' => $cartons->id, 'brand_id' => $packlabs->id]);
        $tea = $this->product('F-TEA', ['primary_category_id' => $drinks->id, 'brand_id' => $baja->id, 'price' => 900]);
        $coffee = $this->product('F-COFFEE', ['primary_category_id' => $drinks->id, 'brand_id' => $packlabs->id, 'stock_quantity' => 0]);
        $this->product('F-HIDDEN', ['brand_id' => $unused->id, 'active' => false]);

        $found = function (string $query) {
            $ids = $this->getJson('/en/marketplace?'.$query)->assertOk()->json('products.*.id');
            sort($ids);

            return $ids;
        };
        $this->actingAs($buyer);
        $this->assertSame([$carton->id, $tea->id, $coffee->id], $found("category_id={$packaging->id},{$drinks->id}"));
        $this->assertSame([$carton->id, $coffee->id], $found("brand={$packlabs->id}"));
        $this->assertSame([$carton->id, $tea->id, $coffee->id], $found("brand={$packlabs->id},{$baja->id}"));
        $this->assertSame([$carton->id], $found("brand={$packlabs->id}&availability=stock"));
        $this->assertSame([$tea->id], $found("category_id={$drinks->id}&brand={$packlabs->id},{$baja->id}&max=10&q=F-&sort=price_low&collection=new"));
        $this->assertSame([$carton->id, $tea->id, $coffee->id], $found('supplier=999'));
        $this->getJson('/en/marketplace?brand=1,x')->assertUnprocessable();

        $this->get('/en/marketplace')->assertViewHas('config', function (array $config) use ($packaging, $cartons) {
            $options = $config['filterOptions'];

            return ! isset($options['suppliers']) && $options['categories']->pluck('label')->all() === ['Drinks', 'Packaging', 'Cartons']
                && $options['categories']->last()['parent'] === (string) $packaging->id
                && $options['categories']->last()['id'] === (string) $cartons->id
                && $options['brands']->pluck('label')->all() === ['Baja', 'Packlabs']
                && $options['stock'] === true;
        });
        ProductApprovalSetting::current()->fill(['require_stock' => true])->save();
        $this->get('/en/marketplace')->assertViewHas('config', fn (array $config) => $config['filterOptions']['stock'] === false);
    }

    public function test_marketplace_search_finds_visible_products_by_tag(): void
    {
        $tag = fn (Product $product, array $names) => ProductTags::save($product, ProductTags::normalize($names));
        $tea = $this->product('T-1');
        $teapot = $this->product('T-2', ['price' => 5000]);
        $hidden = $this->product('T-3', ['active' => false]);
        $tag($tea, ['#Tea', 'قَهْوَة', 'Office Supplies']);
        $tag($teapot, ['teapot', 'office_supplies']);
        $tag($hidden, ['tea', 'secret']);
        $this->actingAs($this->buyer('tags@example.test'));
        $found = fn (string $q, string $more = '') => collect($this->getJson('/en/marketplace?q='.rawurlencode($q).$more)->assertOk()->json('products'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$tea->id], $found('#tea'));
        $this->assertSame([$tea->id], $found('#TEA'));
        $this->assertSame([$tea->id, $teapot->id], $found('tea'));
        $this->assertSame([$teapot->id], $found('#teap'));
        $this->assertSame([$tea->id], $found('#قهوة'));
        $this->assertSame([$tea->id], $found('قهوة'));
        $this->assertSame([$tea->id, $teapot->id], $found('#office supplies'));
        $this->assertSame([$teapot->id], $found('#office_supplies', '&min=40'));
        $this->assertSame([$tea->id], $found('#office_supplies #tea'));
        $this->assertSame([$tea->id], $found('T-1 #office_supplies'));
        $this->assertSame([$tea->id, $teapot->id], $found('#'));
        $this->assertSame([], $found('#secret'));
    }

    public function test_price_filter_uses_the_promotional_price_the_buyer_sees(): void
    {
        $buyer = $this->buyer('buyer@example.test');
        $outsider = $this->buyer('outsider@example.test');
        $promoted = $this->product('PROMO', ['price' => 2000]);
        $regular = $this->product('REGULAR', ['price' => 1700]);
        PromotionalOffer::create([
            'type' => 'percentage', 'translations' => ['en' => ['name' => 'Company deal']],
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'published_at' => now(), 'enabled' => true, 'show_badge' => true,
            'targets' => ['mode' => 'selected', 'products' => [$promoted->id], 'categories' => [], 'brands' => [], 'excluded' => []],
            'audience' => ['mode' => 'companies', 'companies' => [$buyer->company_id], 'groups' => []],
            'rules' => ['value' => 2500, 'stack' => false, 'exclude_promoted' => false], 'priority' => 0,
        ]);

        $this->actingAs($buyer)->getJson('/en/marketplace?max=16')->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('products.0.id', $promoted->id)->assertJsonPath('products.0.price', 1500);
        $this->getJson('/en/marketplace?min=16')->assertJsonPath('pagination.total', 1)->assertJsonPath('products.0.id', $regular->id);
        $this->getJson('/en/marketplace?min=15&max=17')->assertJsonPath('pagination.total', 2);
        $this->actingAs($outsider)->getJson('/en/marketplace?max=16')->assertJsonPath('pagination.total', 0);
        $this->getJson('/en/marketplace?min=18')->assertJsonPath('products.0.id', $promoted->id);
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

    public function test_my_list_keeps_each_buyers_products_and_shows_their_page(): void
    {
        $first = $this->buyer('first@example.test');
        $second = $this->buyer('second@example.test');
        $product = $this->product('LIST-01', ['barcode' => '6280001']);
        $other = $this->product('LIST-02');
        $hidden = $this->product('LIST-HIDDEN', ['active' => false]);

        $this->actingAs($first)->putJson('/en/my-list/'.$product->id)->assertOk()->assertJsonPath('listed', true);
        $this->putJson('/en/my-list/'.$product->id)->assertOk();
        $this->travel(1)->minutes();
        $this->putJson('/en/my-list/'.$other->id)->assertOk();
        $this->putJson('/en/my-list/'.$hidden->id)->assertNotFound();
        $this->assertDatabaseCount('buyer_list_items', 2);
        $this->assertDatabaseCount('buyer_product_wishlist', 0);

        $this->get('/en/marketplace')->assertSee('/en/my-list')
            ->assertViewHas('config', fn (array $config) => $config['myList']['ids']->sort()->values()->all() === [$product->id, $other->id]);
        $this->get('/en/my-list')->assertOk()->assertSee('My List')->assertViewHas('config', function (array $config) use ($product, $other) {
            $rows = $config['listPage']['rows'];

            return array_column($rows, 'id') === [$other->id, $product->id] && $rows[1]['barcode'] === '6280001'
                && $rows[1]['price'] === 1500 && ! array_intersect(['supplier', 'vendor_cost'], array_keys($rows[1]));
        });
        $this->get('/ar/my-list')->assertOk()->assertSee('قائمتي');

        $other->update(['active' => false]);
        $this->get('/en/my-list')->assertViewHas('config', fn (array $config) => array_column($config['listPage']['rows'], 'id') === [$product->id]);

        $this->actingAs($second)->deleteJson('/en/my-list', ['ids' => [$product->id]])->assertOk();
        $this->get('/en/my-list')->assertViewHas('config', fn (array $config) => $config['listPage']['rows'] === []);
        $this->assertDatabaseCount('buyer_list_items', 2);
        $this->actingAs($first)->deleteJson('/en/my-list', ['ids' => [$product->id, $other->id]])->assertOk()->assertJsonPath('listed', false);
        $this->assertDatabaseCount('buyer_list_items', 0);

        $viewer = $this->buyer('viewer@example.test', 'Viewer');
        $this->actingAs($viewer)->get('/en/my-list')->assertNotFound();
        $this->get('/en/marketplace')->assertOk()->assertDontSee('/en/my-list');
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
