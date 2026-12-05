<?php

namespace Tests\Feature;

use App\Models\CatalogBrand;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function entry(string $name, array $data = []): array
    {
        return array_replace([
            'translations' => ['en' => ['name' => $name, 'slug' => str($name)->slug()->toString()]],
            'active' => true,
            'sort_order' => 10,
        ], $data);
    }

    private function category(string $name, ?int $parent = null): int
    {
        return $this->postJson('/en/catalog/categories', $this->entry($name, ['parent_id' => $parent]))
            ->assertCreated()->json('data.id');
    }

    private function product(array $data = []): array
    {
        return array_replace([
            'name' => 'Paper bundle', 'sku' => 'CAT-2026', 'description' => 'Office paper', 'category' => 'Office',
            'unit' => 'Pack', 'price' => '12.35', 'color' => '#EDF2EA', 'illustration' => 'paper', 'active' => true,
        ], $data);
    }

    public function test_three_level_tree_search_read_update_and_protected_deletion(): void
    {
        $this->actingAs($this->admin());
        $root = $this->category('Office');
        $child = $this->category('Stationery', $root);
        $leaf = $this->category('Notebooks', $child);
        $other = $this->category('Furniture');
        $this->postJson('/en/catalog/categories', $this->entry('Fourth level', ['parent_id' => $leaf]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->putJson("/en/catalog/categories/{$root}", $this->entry('Office', ['parent_id' => $child]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->putJson("/en/catalog/categories/{$leaf}", $this->entry('Notebooks', ['parent_id' => $leaf]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->putJson("/en/catalog/categories/{$root}", $this->entry('Office', ['parent_id' => $other]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->deleteJson("/en/catalog/categories/{$child}")->assertUnprocessable()->assertJsonValidationErrors('record');
        $this->getJson('/en/catalog/categories?q=Notebooks')->assertOk()
            ->assertJsonPath('data.0.id', $root)->assertJsonPath('data.0.children.0.children.0.id', $leaf);
        $this->getJson('/en/catalog/categories/options?q=Notebooks')->assertOk()
            ->assertJsonPath('data.0.name', 'Office / Stationery / Notebooks');
        $this->getJson('/en/catalog/categories/options?parent=1')->assertJsonMissing(['id' => $leaf]);
        $this->putJson("/en/catalog/categories/{$leaf}", $this->entry('Pads', ['parent_id' => $other, 'active' => false]))
            ->assertOk()->assertJsonPath('data.parent_id', $other)->assertJsonPath('data.active', false);
        $this->getJson("/en/catalog/categories/{$leaf}")->assertOk()->assertJsonPath('data.name', 'Pads');
        $this->patchJson('/en/catalog/categories/bulk-status', ['ids' => [$leaf], 'active' => true])->assertNoContent();
        $this->getJson("/en/catalog/categories/{$leaf}")->assertJsonPath('data.active', true);
        $this->deleteJson("/en/catalog/categories/{$leaf}")->assertNoContent();
        $this->assertSoftDeleted('catalog_categories', ['id' => $leaf]);
    }

    public function test_brand_media_product_assignments_filters_bulk_status_and_delete(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = $this->category('Office');
        $second = $this->category('Reception');
        $brand = $this->postJson('/en/catalog/brands', $this->entry('Mawrid', ['image' => UploadedFile::fake()->image('logo.png')]))
            ->assertCreated()->json('data.id');
        $this->get('/en/catalog/brands/create')->assertOk()->assertSee('<h2>Add brand</h2>', false);
        $this->get("/en/catalog/brands/{$brand}/edit")->assertOk()->assertSee('<h2>Edit brand</h2>', false);
        $logo = CatalogBrand::findOrFail($brand)->image_path;
        Storage::disk('public')->assertExists($logo);
        $this->putJson("/en/catalog/brands/{$brand}", $this->entry('Mawrid Supplies', ['remove_image' => true]))->assertOk();
        Storage::disk('public')->assertMissing($logo);
        $this->getJson("/en/catalog/brands/{$brand}")->assertJsonPath('data.name', 'Mawrid Supplies');

        $id = $this->postJson('/en/products', $this->product(['category' => null, 'brand_id' => $brand, 'category_ids' => [$category, $second], 'stock_quantity' => 12]))
            ->assertCreated()->assertJsonPath('data.brand.id', $brand)->assertJsonCount(2, 'data.categories')->json('data.id');
        $this->assertSame(1235, Product::findOrFail($id)->price);
        $this->assertSame('Office', Product::findOrFail($id)->category);
        $this->getJson("/en/products?brand_id={$brand}&category_id={$second}&active=1&sort=price_low")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $related = $this->getJson("/en/products?brand_id={$brand}&related=1")->assertOk()
            ->assertJsonPath('meta.per_page', 8)->assertJsonPath('data.0.stock_quantity', 12)
            ->assertJsonCount(2, 'data.0.categories')->assertJsonPath('data.0.sku', 'CAT-2026');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $related->json('data.0.thumbnail_url'));
        $this->getJson("/en/products?category_id={$second}&related=1")->assertOk()
            ->assertJsonPath('meta.per_page', 8)->assertJsonPath('data.0.id', $id);
        $this->getJson("/en/products/{$id}")->assertOk()->assertJsonPath('data.price', '12.35');
        $this->get("/en/products/{$id}")->assertOk()->assertViewIs('admin.catalog.product-details')
            ->assertSee('CAT-2026')->assertSee('Mawrid Supplies');
        $photo = UploadedFile::fake()->image('paper.png')->store('products', 'public');
        Product::findOrFail($id)->update(['image_path' => $photo]);
        $this->get("/en/products/{$id}")->assertOk()->assertSee(Storage::disk('public')->url($photo), false);
        $this->deleteJson("/en/catalog/brands/{$brand}")->assertUnprocessable()->assertJsonValidationErrors('record');
        $this->deleteJson("/en/catalog/categories/{$category}")->assertUnprocessable()->assertJsonValidationErrors('record');

        $this->patchJson('/en/products/bulk-status', ['ids' => [$id, $id + 300], 'active' => false])->assertUnprocessable();
        $this->assertTrue(Product::findOrFail($id)->active);
        $this->patchJson('/en/products/bulk-status', ['ids' => [$id], 'active' => false])->assertNoContent();
        $this->getJson("/en/products?brand_id={$brand}&active=0")->assertJsonCount(1, 'data');
        $this->putJson("/en/products/{$id}", $this->product(['brand_id' => null, 'replace_categories' => true]))
            ->assertOk()->assertJsonPath('data.brand', null)->assertJsonPath('data.stock_quantity', 12)->assertJsonCount(0, 'data.categories');
        $this->patchJson('/en/catalog/brands/bulk-status', ['ids' => [$brand], 'active' => false])->assertNoContent();
        $brandNameOnly = $this->entry('Mawrid Supplies');
        unset($brandNameOnly['active']);
        $this->putJson("/en/catalog/brands/{$brand}", $brandNameOnly)->assertOk()->assertJsonPath('data.active', false);
        $this->getJson('/en/catalog/brands?q=Mawrid&active=1')->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('status_counts.all', 1)
            ->assertJsonPath('status_counts.active', 0)->assertJsonPath('status_counts.inactive', 1);
        $this->deleteJson("/en/catalog/brands/{$brand}")->assertNoContent();
        $this->deleteJson("/en/products/{$id}")->assertNoContent();
    }

    public function test_brand_uploads_use_the_cdn_and_remain_readable_after_switching_upload_disks(): void
    {
        config(['filesystems.public_image_disk' => 'r2']);
        Storage::fake('r2', ['url' => 'https://cdn.example.test']);
        $this->actingAs($this->admin());

        $brand = $this->postJson('/en/catalog/brands', $this->entry('Cloud Brand', [
            'image' => UploadedFile::fake()->image('logo.png'),
        ]))->assertCreated()->json('data.id');

        $reference = CatalogBrand::findOrFail($brand)->image_path;
        $this->assertStringStartsWith('r2:catalog/', $reference);
        $key = substr($reference, 3);
        Storage::disk('r2')->assertExists($key);

        config(['filesystems.public_image_disk' => 'public']);
        $this->getJson("/en/catalog/brands/{$brand}")
            ->assertOk()->assertJsonPath('data.image_url', 'https://cdn.example.test/'.$key);
        $this->putJson("/en/catalog/brands/{$brand}", $this->entry('Cloud Brand', [
            'remove_image' => true,
        ]))->assertOk();
        Storage::disk('r2')->assertMissing($key);
    }

    public function test_removing_a_brand_keeps_its_logo_and_hides_it_from_the_catalog(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $data = $this->entry('Archived brand', ['image' => UploadedFile::fake()->image('archived.png')]);
        $brandId = $this->postJson('/en/catalog/brands', $data)->assertCreated()->json('data.id');
        $path = CatalogBrand::findOrFail($brandId)->image_path;

        $this->deleteJson("/en/catalog/brands/{$brandId}")->assertNoContent();
        $this->assertSoftDeleted('catalog_brands', ['id' => $brandId]);
        Storage::disk('public')->assertExists($path);
        $this->getJson("/en/catalog/brands/{$brandId}")->assertNotFound();
        $this->getJson('/en/catalog/brands/options')->assertJsonCount(0, 'data');
        $this->postJson('/en/products', $this->product(['brand_id' => $brandId]))
            ->assertUnprocessable()->assertJsonValidationErrors('brand_id');
        $this->postJson('/en/catalog/brands', $this->entry('Archived brand'))
            ->assertUnprocessable()->assertJsonValidationErrors('translations.en.slug');
    }

    public function test_brand_csv_roundtrip_and_selected_deletion(): void
    {
        $this->actingAs($this->admin());
        $csv = UploadedFile::fake()->createWithContent('brands.csv', "\xEF\xBB\xBFname_en,name_ar,active\nAtlas,أطلس,1\nCedar,أرز,0\n");
        $this->postJson('/en/catalog/brands/import', ['file' => $csv])->assertNoContent();
        $brands = $this->getJson('/en/catalog/brands')->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame('أطلس', $brands[0]['translations']['ar']['name']);
        $this->assertFalse($brands[1]['active']);
        $csvResponse = $this->get('/en/catalog/brands/export')->assertOk()->assertDownload('brands.csv');
        $this->assertStringContainsString('Cedar,أرز,0', $csvResponse->streamedContent());

        $product = $this->postJson('/en/products', $this->product(['brand_id' => $brands[0]['id']]))->assertCreated()->json('data.id');
        $ids = array_column($brands, 'id');
        $this->deleteJson('/en/catalog/brands/selected', ['ids' => $ids])->assertUnprocessable();
        $this->assertDatabaseCount('catalog_brands', 2);
        $this->deleteJson("/en/products/{$product}")->assertNoContent();
        $this->deleteJson('/en/catalog/brands/selected', ['ids' => $ids])->assertNoContent();
        $this->assertDatabaseCount('catalog_brands', 2);
        foreach ($ids as $id) {
            $this->assertSoftDeleted('catalog_brands', ['id' => $id]);
        }
        $this->getJson('/en/catalog/brands')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_localized_content_slug_validation_and_fallback(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->entry('Paper', ['translations' => [
            'en' => ['name' => 'Paper', 'description' => 'Office paper', 'slug' => 'paper'],
            'ar' => ['name' => 'أوراق', 'slug' => 'أوراق-المكتب', 'seo_title' => 'أوراق مكتبية'],
        ]]);
        $id = $this->postJson('/ar/catalog/categories', $payload)->assertCreated()
            ->assertJsonPath('data.name', 'أوراق')->assertJsonPath('data.description', 'Office paper')->json('data.id');
        $this->getJson('/ar/catalog/categories?q='.urlencode('أوراق'))->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson("/en/catalog/categories/{$id}")->assertOk()->assertJsonPath('data.name', 'Paper')
            ->assertJsonPath('data.translations.ar.seo_title', 'أوراق مكتبية');
        $this->postJson('/ar/catalog/categories', $payload)->assertUnprocessable()->assertJsonValidationErrors('translations.en.slug');
        $this->postJson('/ar/products', $this->product(['translations' => ['ar' => ['name' => 'حزمة ورق', 'slug' => 'حزمة-ورق']]]))
            ->assertCreated()->assertJsonPath('data.name', 'حزمة ورق')->assertJsonPath('data.translations.en.name', 'Paper bundle');
        $this->get('/ar/catalog/categories')->assertOk()->assertSee('dir="rtl"', false)->assertSee('الفئات');
        $this->get('/en/catalog/brands')->assertOk()->assertSee('dir="ltr"', false)->assertSee('Brands');
        $this->get('/ar/products')->assertOk()->assertSee('المنتجات');
    }

    public function test_granular_permissions_options_and_admin_access(): void
    {
        $this->getJson('/en/catalog/brands')->assertUnauthorized();
        $admin = $this->admin();
        $staff = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.platform-roles.store'), [
            'name' => 'Catalog Reader', 'permissions' => ['catalog.products.view', 'catalog.categories.view'],
        ])->assertRedirect();
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', 'Catalog Reader')->firstOrFail();
        $this->put(route('admin.platform-roles.assign', $role), ['email' => $staff->email, 'assigned' => true])->assertRedirect();
        $category = $this->category('Office');
        $id = $this->postJson('/en/products', $this->product())->assertCreated()->json('data.id');

        $this->actingAs($staff)->get('/en/products')->assertOk()->assertDontSee('href="/en/catalog/brands"', false);
        $this->getJson('/en/catalog/brands')->assertForbidden();
        $this->get('/en/catalog/brands/create')->assertForbidden();
        $this->getJson('/en/catalog/brands/options')->assertOk();
        $this->getJson('/en/catalog/categories')->assertOk();
        $this->postJson('/en/catalog/categories', $this->entry('Disallowed'))->assertForbidden();
        $this->putJson("/en/catalog/categories/{$category}", $this->entry('Disallowed'))->assertForbidden();
        $this->deleteJson("/en/catalog/categories/{$category}")->assertForbidden();
        $this->get('/en/products/create')->assertForbidden();
        $this->putJson("/en/products/{$id}", $this->product())->assertForbidden();
        $this->patchJson('/en/products/bulk-status', ['ids' => [$id], 'active' => false])->assertForbidden();
        $this->deleteJson("/en/products/{$id}")->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $id, 'active' => true]);
    }

    public function test_migration_links_existing_product_labels_without_rewriting_products(): void
    {
        $workflow = require database_path('migrations/2026_12_04_000004_extend_product_catalogue_workflow.php');
        $workflow->down();
        $migration = require database_path('migrations/2026_11_30_000001_create_catalog_management_tables.php');
        $migration->down();
        $product = Product::create(['name' => 'Legacy paper', 'category' => 'Office Supplies', 'sku' => 'LEGACY-1',
            'description' => 'Existing', 'price' => 1000, 'unit' => 'Pack', 'illustration' => 'paper', 'color' => '#EDF2EA', 'active' => true]);
        $migration->up();
        (require database_path('migrations/2026_11_30_000005_add_soft_deletes_to_catalog_categories.php'))->up();

        $this->assertSame('Office Supplies', $product->fresh()->category);
        $this->assertSame('Office Supplies', $product->categories()->sole()->catalogText('name'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'translations' => null, 'brand_id' => null]);
        $workflow->up();
    }

    public function test_pagination_and_existing_marketplace_product_contract(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        for ($index = 0; $index < 16; $index++) {
            $this->category('Category '.$index);
        }
        $this->getJson('/en/catalog/categories?page=2&sort=newest')->assertJsonPath('meta.total', 16)->assertJsonCount(6, 'data');
        $customer = app(WorkspaceService::class)->create(['name' => 'Buyer', 'company' => 'Buyer Company', 'email' => 'catalog-buyer@example.test', 'password' => 'Test-Password-123']);
        setPermissionsTeamId(null);
        $this->actingAs($admin)->post('/en/products', $this->product())->assertRedirect('/en/products');
        $this->actingAs($customer)->get('/en/marketplace')->assertOk()->assertSee('Paper bundle');
        $id = Product::where('sku', 'CAT-2026')->value('id');
        $this->actingAs($admin)->put("/en/products/{$id}", $this->product(['active' => false]))->assertRedirect('/en/products');
        $this->actingAs($customer)->get('/en/marketplace')->assertOk()->assertDontSee('Paper bundle');
    }
}
