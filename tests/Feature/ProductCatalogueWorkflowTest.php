<?php

namespace Tests\Feature;

use App\Jobs\RunCatalogueImport;
use App\Models\CatalogCategory;
use App\Models\CatalogUnit;
use App\Models\Product;
use App\Models\ProductApprovalSetting;
use App\Models\ProductAuditEntry;
use App\Models\ProductChangeRequest;
use App\Models\ProductImportBatch;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\CatalogueDecision;
use App\Services\PlatformAccess;
use App\Services\ProductCatalogue\CatalogueImport;
use App\Services\ProductCatalogue\CatalogueWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCatalogueWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/en/catalogue';
    private const VENDOR = '/en/vendor/catalogue';

    private function admin(): User
    {
        $user = User::factory()->create();
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function vendor(): User
    {
        $user = User::factory()->create();
        Vendor::forceCreate([
            'user_id' => $user->id, 'name_en' => 'Supplier', 'name_ar' => 'المورد', 'mobile' => '0500000000',
            'status' => 'active', 'portal_setup_pending' => false,
        ]);

        return $user;
    }

    private function complete(array $overrides = []): array
    {
        $category = CatalogCategory::create(['translations' => ['en' => ['name' => 'Office'], 'ar' => ['name' => 'المكتب']], 'active' => true]);
        $unit = CatalogUnit::create(['translations' => ['en' => ['name' => 'Piece'], 'ar' => ['name' => 'قطعة']], 'active' => true]);

        return $overrides + [
            'name_en' => 'Paper', 'name_ar' => 'ورق', 'description_en' => 'Writing paper', 'description_ar' => 'ورق للكتابة',
            'primary_category_id' => $category->id, 'unit_id' => $unit->id, 'vendor_sku' => '00001',
            'price' => '40.00', 'vendor_cost' => '25.00', 'stock_quantity' => 150, 'available' => true,
        ];
    }

    public function test_admin_products_page_mounts_and_its_api_returns_catalogue_rows(): void
    {
        $this->actingAs($this->admin());
        $id = $this->postJson(self::ADMIN.'/products', $this->complete(['sku' => 'PAGE-001', 'stock_quantity' => 0]))->assertCreated()->json('id');

        $this->get('/en/products')->assertOk()->assertSee('product-catalogue')->assertSee('product-catalogue-config')
            ->assertSee('/build/assets/product-catalogue-');
        $this->get('/en/catalogue/products/create')->assertOk()->assertSee('product-catalogue-config');
        $this->get('/en/catalogue/products/'.$id.'/edit')->assertOk()->assertSee('product-catalogue-config');
        $this->get('/en/products/create')->assertRedirect('/en/catalogue/products/create');
        $this->get('/en/products/'.$id.'/edit')->assertRedirect('/en/catalogue/products/'.$id.'/edit');
        $this->getJson(self::ADMIN.'/products')->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.sku', 'PAGE-001')->assertJsonPath('data.0.category_name', 'Office')
            ->assertJsonPath('data.0.unit_name', 'Piece');
        $this->getJson(self::ADMIN.'/products?status=approved')->assertJsonPath('total', 1);
        $this->getJson(self::ADMIN.'/products?out_of_stock=1')->assertJsonPath('total', 1);
    }

    public function test_vendor_drafts_reviews_and_live_proposals_are_isolated(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $vendor = $this->vendor();
        $other = $this->vendor();
        $prefix = self::VENDOR.'/products';
        $this->actingAs($vendor)->postJson($prefix, ['name_en' => 'Draft paper'])->assertUnprocessable()
            ->assertJsonValidationErrors(['name_ar', 'description_en', 'description_ar', 'primary_category_id', 'unit_id', 'vendor_sku', 'vendor_cost']);
        $data = $this->complete(['barcode' => 'INT-PAPER-1']);
        $id = $this->postJson($prefix, $data)->assertCreated()
            ->assertJsonPath('approval_status', 'draft')->json('id');
        $this->actingAs($other)->getJson($prefix)->assertJsonPath('total', 0);
        $this->putJson($prefix.'/'.$id, ['available' => true])->assertNotFound();

        $this->actingAs($vendor)->putJson($prefix.'/'.$id, $data + ['submit' => true])->assertOk()->assertJsonPath('approval_status', 'pending');
        $this->assertFalse(Product::visibleToCustomers()->whereKey($id)->exists());
        $request = ProductChangeRequest::latest('id')->firstOrFail();

        $this->actingAs($admin)->postJson(self::ADMIN.'/review', ['ids' => [$request->id], 'decision' => 'rejected'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson(self::ADMIN.'/review', ['ids' => [$request->id], 'decision' => 'changes_requested', 'reason' => 'Correct the description.'])->assertNoContent();
        $this->actingAs($vendor)->putJson($prefix.'/'.$id, ['description_en' => 'Revised', 'submit' => true])->assertOk();
        $second = ProductChangeRequest::latest('id')->firstOrFail();
        $this->actingAs($admin)->postJson(self::ADMIN.'/review', ['ids' => [$second->id], 'decision' => 'approved'])->assertNoContent();
        $this->assertFalse(Product::visibleToCustomers()->whereKey($id)->exists());
        $this->patchJson(self::ADMIN.'/products/'.$id.'/control', ['active' => true])->assertNoContent();
        $this->assertTrue(Product::visibleToCustomers()->whereKey($id)->exists());

        $this->actingAs($vendor)->putJson($prefix.'/'.$id, ['vendor_cost' => '30.00', 'price' => '45.00', 'stock_quantity' => 250, 'submit' => true])->assertOk()
            ->assertJsonPath('vendor_cost', '25.00')->assertJsonPath('price', '40.00')->assertJsonPath('stock_quantity', 250)
            ->assertJsonMissingPath('admin_notes');
        $change = ProductChangeRequest::latest('id')->firstOrFail();
        $this->putJson($prefix.'/'.$id, ['stock_quantity' => 275])->assertOk();
        $this->actingAs($admin)->postJson(self::ADMIN.'/review', ['ids' => [$change->id], 'decision' => 'approved'])->assertNoContent();
        $this->assertDatabaseHas('products', ['id' => $id, 'vendor_cost' => 3000, 'price' => 4500, 'stock_quantity' => 275]);
        $this->assertDatabaseHas('product_audit_entries', ['product_id' => $id, 'action' => 'committed', 'field' => 'price']);
        Notification::assertSentTo($vendor, CatalogueDecision::class);
    }

    public function test_admin_policy_bulk_review_and_price_conflicts(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(self::ADMIN.'/approval-settings')->assertNotFound();
        $this->actingAs($admin)->getJson(self::ADMIN.'/approval-policy')->assertOk();
        $this->putJson(self::ADMIN.'/approval-policy', [
            'admin_auto_approve' => false, 'admin_auto_publish' => false, 'require_stock' => false,
            'rules' => ['vendor_cost' => ['mode' => 'percent', 'threshold' => 1000]],
        ])->assertNoContent();
        $data = $this->complete();
        $first = $this->postJson(self::ADMIN.'/products', $data + ['sku' => 'MW-A'])->assertCreated()->json('id');
        $second = $this->postJson(self::ADMIN.'/products', $data + ['sku' => 'MW-B'])->assertCreated()->json('id');
        $this->patchJson(self::ADMIN.'/products/'.$first.'/control', ['active' => true])->assertUnprocessable();
        $ids = ProductChangeRequest::whereIn('product_id', [$first, $second])->pluck('id')->all();
        $this->postJson(self::ADMIN.'/review', ['ids' => [...$ids, 999], 'decision' => 'approved'])->assertUnprocessable();
        $this->assertDatabaseHas('products', ['id' => $first, 'approval_status' => 'pending']);
        $this->postJson(self::ADMIN.'/review', ['ids' => $ids, 'decision' => 'approved'])->assertNoContent();
        $this->assertDatabaseHas('products', ['id' => $second, 'approval_status' => 'approved']);
    }

    public function test_xlsx_partial_validation_confirmation_and_replay(): void
    {
        Bus::fake();
        Storage::fake('local');
        $vendor = $this->vendor();
        $other = $this->vendor();
        $input = $this->complete(['barcode' => 'INT-PAPER-1']);
        $columns = CatalogueWorkbook::columns('new', true);
        $row = array_map(fn ($column) => match ($column) {
            'available' => '1', default => $input[$column] ?? null,
        }, $columns);
        $invalid = $row;
        $invalid[array_search('barcode', $columns)] = 'invalid';
        $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns, $row, $invalid]]);
        try {
            $batch = $this->actingAs($vendor)->postJson(self::VENDOR.'/imports', [
                'kind' => 'new', 'file' => new UploadedFile($path, 'products.xlsx', null, null, true),
            ])->assertAccepted()->json('id');
            $this->postJson(self::VENDOR.'/imports', ['kind' => 'new', 'file' => new UploadedFile($path, 'products.xlsx', null, null, true)])
                ->assertOk()->assertJsonPath('id', $batch);
            $this->actingAs($other)->getJson(self::VENDOR.'/imports/'.$batch.'/original')->assertNotFound();
            $this->actingAs($vendor);
            (new RunCatalogueImport($batch, 'validate'))->handle(app(CatalogueImport::class));
            $this->getJson(self::VENDOR.'/imports/'.$batch)->assertOk()->assertJsonPath('batch.status', 'ready')->assertJsonPath('batch.failed', 1);
            $this->assertDatabaseCount('products', 0);
            $this->postJson(self::VENDOR.'/imports/'.$batch.'/confirm', ['mode' => 'atomic'])->assertUnprocessable();
            $this->postJson(self::VENDOR.'/imports/'.$batch.'/confirm', ['mode' => 'partial'])->assertAccepted();
            (new RunCatalogueImport($batch, 'process'))->handle(app(CatalogueImport::class));
            (new RunCatalogueImport($batch, 'process'))->handle(app(CatalogueImport::class));
            $this->assertDatabaseCount('products', 1);
            $this->assertDatabaseHas('products', ['vendor_sku' => '00001', 'approval_status' => 'pending', 'active' => false]);
            $this->assertSame('partial', ProductImportBatch::findOrFail($batch)->status);
        } finally {
            unlink($path);
        }
    }
    public function test_bulk_updates_compare_live_prices_and_atomic_conflicts_roll_back(): void
    {
        Bus::fake();
        Storage::fake('local');
        $admin = $this->admin();
        $vendor = $this->vendor();
        $input = $this->complete();
        $this->actingAs($vendor);
        $first = $this->postJson(self::VENDOR.'/products', $input + ['submit' => true])->assertCreated()->json('id');
        $second = $this->postJson(self::VENDOR.'/products', ['vendor_sku' => '00002'] + $input + ['submit' => true])->assertCreated()->json('id');
        $this->actingAs($admin)->postJson(self::ADMIN.'/review', [
            'ids' => ProductChangeRequest::pluck('id')->all(), 'decision' => 'approved',
        ])->assertNoContent();

        $this->actingAs($vendor);
        $columns = CatalogueWorkbook::columns('light', true);
        $a = ['vendor_sku' => '00001', 'vendor_cost' => '30.00', 'stock_quantity' => '0'];
        $b = ['vendor_sku' => '00002', 'vendor_cost' => '29.00', 'stock_quantity' => '260'];
        $path = CatalogueWorkbook::write(['Products' => [
            ['Template', 'MUWRID-1:light'], $columns, array_map(fn ($field) => $a[$field] ?? null, $columns),
            array_map(fn ($field) => $b[$field] ?? null, $columns),
        ]]);
        try {
            $batch = $this->postJson(self::VENDOR.'/imports', [
                'kind' => 'light', 'file' => new UploadedFile($path, 'update.xlsx', null, null, true),
            ])->assertAccepted()->json('id');
            (new RunCatalogueImport($batch, 'validate'))->handle(app(CatalogueImport::class));
            $this->getJson(self::VENDOR.'/imports/'.$batch)->assertOk()
                ->assertJsonPath('rows.data.0.comparison.vendor_cost.old', 2500)
                ->assertJsonPath('rows.data.0.comparison.vendor_cost.action', 'approval')
                ->assertJsonPath('rows.data.0.comparison.stock_quantity.new', 0);
            $this->putJson(self::VENDOR.'/products/'.$second, ['stock_quantity' => 180])->assertOk();
            $this->postJson(self::VENDOR.'/imports/'.$batch.'/confirm', ['mode' => 'atomic'])->assertAccepted();
            (new RunCatalogueImport($batch, 'process'))->handle(app(CatalogueImport::class));
            $this->assertDatabaseHas('products', ['id' => $first, 'stock_quantity' => 150, 'vendor_cost' => 2500]);
            $this->assertDatabaseHas('product_import_batches', ['id' => $batch, 'status' => 'failed', 'successful' => 0]);
            $this->assertDatabaseCount('product_change_requests', 2);
        } finally {
            unlink($path);
        }

        $path = CatalogueWorkbook::write(['Products' => [
            ['Template', 'MUWRID-1:light'], $columns, array_map(fn ($field) => $a[$field] ?? null, $columns),
        ]]);
        try {
            $batch = $this->postJson(self::VENDOR.'/imports', [
                'kind' => 'light', 'file' => new UploadedFile($path, 'update-one.xlsx', null, null, true),
            ])->assertAccepted()->json('id');
            (new RunCatalogueImport($batch, 'validate'))->handle(app(CatalogueImport::class));
            $this->postJson(self::VENDOR.'/imports/'.$batch.'/confirm', ['mode' => 'atomic'])->assertAccepted();
            (new RunCatalogueImport($batch, 'process'))->handle(app(CatalogueImport::class));
            $this->assertDatabaseHas('products', ['id' => $first, 'stock_quantity' => 0, 'vendor_cost' => 2500]);
            $this->assertDatabaseHas('product_import_batches', ['id' => $batch, 'status' => 'completed', 'successful' => 1, 'change_requests' => 1]);
            $this->assertDatabaseHas('product_audit_entries', ['product_id' => $first, 'import_id' => $batch, 'action' => 'proposed']);
        } finally {
            unlink($path);
        }
    }

    public function test_gallery_is_private_until_approved_and_published(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $vendor = $this->vendor();
        $other = $this->vendor();
        $this->actingAs($vendor);
        $product = $this->postJson(self::VENDOR.'/products', $this->complete())->assertCreated()->json('id');
        $image = $this->postJson(self::VENDOR.'/products/'.$product.'/images', ['image' => UploadedFile::fake()->image('product.png')])
            ->assertCreated()->json('id');
        $imageUrl = '/en/catalogue-image/'.$product.'/'.$image;
        $this->get($imageUrl)->assertNotFound();
        $this->actingAs($other)->get(self::VENDOR.'/products/'.$product.'/images/'.$image)->assertNotFound();
        $this->actingAs($vendor)->putJson(self::VENDOR.'/products/'.$product, ['gallery_ids' => [$image], 'submit' => true])->assertOk();
        $this->get($imageUrl)->assertNotFound();
        $request = ProductChangeRequest::latest('id')->firstOrFail();
        $this->actingAs($admin)->postJson(self::ADMIN.'/review', ['ids' => [$request->id], 'decision' => 'approved'])->assertNoContent();
        $this->patchJson(self::ADMIN.'/products/'.$product.'/control', ['active' => true])->assertNoContent();
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->patchJson(self::ADMIN.'/products/'.$product.'/control', ['operational_status' => 'suspended'])->assertNoContent();
        $this->get($imageUrl)->assertNotFound();
        $this->patchJson(self::ADMIN.'/products/'.$product.'/control', ['operational_status' => 'active'])->assertNoContent();
        $this->get($imageUrl)->assertNotFound();
    }


    public function test_editor_saves_an_admin_draft_with_media_and_updates_the_primary_image(): void
    {
        config(['filesystems.public_image_disk' => 'r2']);
        Storage::fake('r2', ['url' => 'https://cdn.example.test']);
        $vendor = $this->vendor()->vendor;
        $admin = $this->admin();
        $endpoint = self::ADMIN.'/products';
        $this->actingAs($admin);
        $this->postJson($endpoint, ['draft' => true])->assertUnprocessable()->assertJsonValidationErrors('vendor_id');
        $this->postJson($endpoint, ['draft' => true, 'vendor_id' => $vendor->id])->assertUnprocessable()
            ->assertJsonValidationErrors(['name_en', 'name_ar', 'primary_category_id', 'unit_id', 'vendor_cost']);
        $details = $this->complete(['vendor_id' => $vendor->id, 'name_en' => 'Bottle']);
        $primaryUpload = UploadedFile::fake()->image('two.png', 720, 480);
        $product = $this->post($endpoint, [
            'editor_payload' => json_encode($details + ['draft' => true, 'gallery_ids' => [-2, -1]]),
            'uploads' => [UploadedFile::fake()->image('one.png'), $primaryUpload],
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('approval_status', 'draft')->json();

        $this->getJson(self::ADMIN.'/options')->assertOk()->assertJsonPath('vendors.0.id', $vendor->id);
        $ineligible = $this->vendor()->vendor;
        $ineligible->update(['status' => 'suspended']);
        $this->postJson($endpoint, ['draft' => true, 'vendor_id' => $ineligible->id])->assertUnprocessable()
            ->assertJsonValidationErrors('vendor_id');
        $this->putJson($endpoint.'/'.$product['id'], ['minimum_order' => 0, 'stock_quantity' => -1])->assertUnprocessable()
            ->assertJsonValidationErrors(['minimum_order', 'stock_quantity']);

        [$primary, $secondary] = $product['gallery_ids'];
        $this->assertGreaterThan($secondary, $primary);
        $path = \App\Models\ProductImage::findOrFail($primary)->path;
        $this->assertStringStartsWith('r2:products/', $path);
        $key = substr($path, strlen('r2:'));
        Storage::disk('r2')->assertExists($key);
        $this->assertSame($primaryUpload->get(), Storage::disk('r2')->get($key));
        $url = 'https://cdn.example.test/'.$key;
        $this->assertSame($url, $product['gallery_urls'][$primary]);
        $this->assertMatchesRegularExpression('~^products/[0-9a-f-]{36}\.png$~', $key);
        $thumbnailKey = 'products/thumb/'.basename($key);
        Storage::disk('r2')->assertExists($thumbnailKey);
        $this->assertSame('https://cdn.example.test/'.$thumbnailKey, $product['thumbnail_url']);
        $dimensions = getimagesizefromstring(Storage::disk('r2')->get($thumbnailKey));
        $this->assertSame([360, 240, IMAGETYPE_PNG], array_slice($dimensions, 0, 3));
        $this->get($endpoint.'/'.$product['id'].'/images/'.$primary)->assertRedirect($url);
        $this->get('/en/catalogue-image/'.$product['id'].'/'.$primary)->assertNotFound();
        $this->putJson($endpoint.'/'.$product['id'], ['draft' => true, 'name_ar' => null])->assertUnprocessable()->assertJsonValidationErrors('name_ar');

        $updated = $this->post($endpoint.'/'.$product['id'], [
            '_method' => 'PUT',
            'editor_payload' => json_encode($details + ['draft' => false, 'gallery_ids' => [$secondary, -1]]),
            'uploads' => [UploadedFile::fake()->image('replacement.webp')],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('approval_status', 'approved')
            ->assertJsonPath('gallery_ids.0', $secondary)->assertJsonPath('name_ar', 'ورق')->json();
        $this->assertNotContains($primary, $updated['gallery_ids']);
        $this->assertCount(2, $updated['gallery_ids']);
        $this->assertStringStartsWith('https://cdn.example.test/products/', $updated['gallery_urls'][$updated['gallery_ids'][1]]);
        $record = Product::findOrFail($product['id']);
        $totals = \App\Services\ProductCatalogue\CatalogueTotals::calculate([$record], [$record->id => 1]);
        $this->assertSame(['subtotal' => 4000, 'tax' => 600, 'total' => 4600], $totals);
    }

    public function test_admin_tags_are_shared_normalized_and_only_logged_when_changed(): void
    {
        $this->actingAs($this->admin());
        $url = self::ADMIN.'/products';
        $id = $this->postJson($url, $this->complete(['tags' => ['#Coffee', 'coffee ', 'Office Chair', 'قهوة']]))
            ->assertCreated()->assertJsonPath('tags', ['coffee', 'office_chair', 'قهوة'])->json('id');
        $other = $this->postJson($url, $this->complete(['vendor_sku' => '00002', 'tags' => ['COFFEE']]))->assertCreated()->json('id');
        $this->assertDatabaseCount('tags', 3);
        $log = fn () => ProductAuditEntry::where(['product_id' => $id, 'field' => 'tags', 'action' => 'updated'])->count();

        $this->putJson("$url/$id", ['tags' => ['قهوة', 'Office_Chair', '#coffee']])->assertOk();
        $this->assertSame(0, $log());
        $this->putJson("$url/$id", ['name_en' => 'Renamed'])->assertOk()->assertJsonCount(3, 'tags');
        $this->putJson("$url/$id", ['tags' => []])->assertOk()->assertJsonPath('tags', null);
        $this->assertSame(1, $log());
        $this->getJson(self::ADMIN.'/options')->assertOk()->assertJsonPath('tags', ['coffee']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.id', $other)->assertJsonPath('data.0.tags', ['coffee']);
        $this->putJson("$url/$id", ['tags' => array_map(fn ($i) => "t$i", range(1, 21))])->assertJsonValidationErrors('tags');
        $this->putJson("$url/$id", ['tags' => [str_repeat('a', 51)]])->assertJsonValidationErrors('tags.0');
    }

    public function test_variant_skus_prices_and_stock_follow_workflow_permissions(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $first = (string) \Illuminate\Support\Str::uuid();
        $second = (string) \Illuminate\Support\Str::uuid();
        $rows = [
            ['id' => $first, 'options' => [['name' => 'Color', 'value' => 'Black']], 'vendor_sku' => 'BLACK', 'vendor_cost' => '25.50', 'enabled' => true],
            ['id' => $second, 'options' => [['name' => 'Color', 'value' => 'White']], 'vendor_sku' => 'WHITE', 'vendor_cost' => '20.00', 'enabled' => true],
        ];
        $endpoint = self::VENDOR.'/products';
        $this->actingAs($vendor);
        $this->postJson($endpoint, ['vendor_id' => $this->vendor()->vendor->id])->assertUnprocessable()->assertJsonValidationErrors('vendor_id');
        $product = $this->postJson($endpoint, $this->complete([
            'variants' => $rows, 'variant_stock' => [$first => 10, $second => 15], 'submit' => true,
        ]))->assertCreated()->assertJsonPath('approval_status', 'pending')
            ->assertJsonPath('variant_stock.'.$first, 10)->assertJsonPath('variants.0.vendor_cost', '25.50')->json();
        $this->assertStringStartsWith('MWV-', $product['variants'][0]['sku']);
        $url = $endpoint.'/'.$product['id'];
        $this->putJson($url, ['variants' => [['price' => '40.00'] + $rows[0], $rows[1]]])->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.price');
        $this->putJson($url, ['variant_stock' => [$first => 7]])->assertOk()->assertJsonPath('variant_stock.'.$first, 7);
        $request = ProductChangeRequest::where('product_id', $product['id'])->sole();
        $this->actingAs($admin)->postJson(self::ADMIN.'/review', ['ids' => [$request->id], 'decision' => 'approved'])->assertNoContent();
        $this->patchJson(self::ADMIN.'/products/'.$product['id'].'/control', ['active' => true])->assertUnprocessable();
        $this->actingAs($vendor)->putJson($url, ['variants' => [$rows[0]], 'submit' => true])->assertUnprocessable()
            ->assertJsonValidationErrors('variants');
        $this->get($endpoint.'/create?duplicate='.$product['id'])->assertOk()->assertSee('duplicate_variants');
    }
    public function test_vendor_summary_links_to_a_bilingual_vendor_scoped_catalogue(): void
    {
        $vendor = $this->vendor()->vendor;
        $other = $this->vendor()->vendor;
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(self::ADMIN.'/products', $this->complete([
            'vendor_id' => $vendor->id, 'name_en' => 'Summary catalogue item',
        ]))->assertCreated();
        $this->postJson(self::ADMIN.'/products', $this->complete([
            'vendor_id' => $other->id, 'name_en' => 'Different supplier item',
        ]))->assertCreated();

        $this->get('/en/vendors')->assertOk()->assertSee('admin-buyer-directory');
        $this->getJson('/en/vendors')->assertOk()->assertJsonFragment(['summary' => route('admin.vendors.show', $vendor)]);
        $this->get('/en/vendors/'.$vendor->id)->assertOk()->assertSee('Vendor Summary')
            ->assertSee('Summary catalogue item')->assertDontSee('Different supplier item');
        $this->get('/ar/vendors/'.$vendor->id)->assertOk()->assertSee('ملخص المورد');
        $this->actingAs($other->account)->get('/en/vendors/'.$vendor->id)->assertForbidden();
    }
}
