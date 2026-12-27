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

    public function test_admin_import_assigns_every_product_to_the_selected_vendor(): void
    {
        Bus::fake();
        Storage::fake('local');
        $vendor = $this->vendor()->vendor;
        $other = $this->vendor()->vendor;
        $columns = CatalogueWorkbook::columns('new', false);
        $this->assertNotContains('vendor_id', $columns);
        $input = $this->complete(['available' => '1']);
        $row = fn (array $columns, array $extra) => array_map(fn ($column) => ($extra + $input)[$column] ?? null, $columns);
        $older = ['vendor_id', ...$columns];
        $new = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns, $row($columns, ['sku' => 'NEW-1'])]]);
        $old = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $older,
            $row($older, ['sku' => 'OLD-1', 'vendor_sku' => 'O1', 'vendor_id' => $other->id]), $row($older, ['sku' => 'OLD-2', 'vendor_sku' => 'O2'])]]);
        $upload = fn (string $path, array $extra) => $this->postJson(self::ADMIN.'/imports', $extra + [
            'kind' => 'new', 'file' => new UploadedFile($path, 'products.xlsx', null, null, true),
        ]);
        try {
            $this->actingAs($this->admin());
            $upload($new, [])->assertUnprocessable()->assertJsonValidationErrors('vendor_id');
            $upload($new, ['vendor_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('vendor_id');
            $batch = $upload($new, ['vendor_id' => $vendor->id])->assertAccepted()->json('id');
            $upload($new, ['vendor_id' => $vendor->id])->assertOk()->assertJsonPath('id', $batch);
            $this->assertNotSame($batch, $upload($new, ['vendor_id' => $other->id])->assertAccepted()->json('id'));

            (new RunCatalogueImport($batch, 'validate'))->handle(app(CatalogueImport::class));
            $this->getJson(self::ADMIN.'/imports/'.$batch)->assertOk()->assertJsonPath('batch.status', 'ready')
                ->assertJsonPath('batch.target_vendor_name', 'Supplier')
                ->assertJsonPath('rows.data.0.category_name', 'Office')->assertJsonPath('rows.data.0.unit_name', 'Piece');
            $this->postJson(self::ADMIN.'/imports/'.$batch.'/confirm', ['mode' => 'partial'])->assertAccepted();
            (new RunCatalogueImport($batch, 'process'))->handle(app(CatalogueImport::class));
            $this->assertDatabaseHas('products', ['sku' => 'NEW-1', 'vendor_id' => $vendor->id]);

            $product = Product::where('sku', 'NEW-1')->firstOrFail();
            $this->deleteJson(self::ADMIN.'/products/selected', ['ids' => [$product->id]])->assertNoContent();
            $this->assertDatabaseMissing('products', ['id' => $product->id]);
            $this->assertNotSame($batch, $upload($new, ['vendor_id' => $vendor->id])->assertAccepted()->json('id'));

            $batch = $upload($old, ['vendor_id' => $vendor->id])->assertAccepted()->json('id');
            (new RunCatalogueImport($batch, 'validate'))->handle(app(CatalogueImport::class));
            $rows = ProductImportBatch::findOrFail($batch)->rows()->orderBy('number')->get();
            $this->assertSame(['invalid', 'valid'], $rows->pluck('status')->all());
            $this->assertArrayHasKey('vendor_id', $rows[0]->errors);
            $this->assertSame($vendor->id, $rows[1]->comparison['vendor_id']['new']);
        } finally {
            unlink($new);
            unlink($old);
        }
    }

    public function test_admin_import_runs_without_a_queue_worker(): void
    {
        config(['queue.default' => 'database']);
        Storage::fake('local');
        $vendor = $this->vendor()->vendor;
        $columns = CatalogueWorkbook::columns('new', false);
        $input = $this->complete(['available' => '1']);
        $rows = array_map(fn ($number) => array_map(fn ($column) => (['sku' => 'RUN-'.$number, 'vendor_sku' => 'R'.$number] + $input)[$column] ?? null, $columns), range(1, 60));
        $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns, ...$rows]]);
        $upload = fn () => $this->postJson(self::ADMIN.'/imports', [
            'kind' => 'new', 'vendor_id' => $vendor->id, 'file' => new UploadedFile($path, 'products.xlsx', null, null, true),
        ]);
        try {
            CatalogUnit::query()->update(['deleted_at' => now()]);
            $this->actingAs($this->admin());
            $id = $upload()->assertAccepted()->json('id');
            $url = self::ADMIN.'/imports/'.$id;
            $this->getJson($url)->assertJsonPath('batch.status', 'validation_failed')->assertJsonPath('batch.failed', 60);

            CatalogUnit::withTrashed()->update(['deleted_at' => null]);
            $upload()->assertOk()->assertJsonPath('id', $id);
            $this->getJson($url)->assertJsonPath('batch.status', 'ready')->assertJsonPath('batch.failed', 0);

            $this->postJson($url.'/confirm', ['mode' => 'partial'])->assertAccepted();
            $this->getJson($url)->assertJsonPath('batch.status', 'completed')->assertJsonPath('batch.created_products', 60);
            $this->assertDatabaseCount('jobs', 0);
        } finally {
            unlink($path);
        }
    }

    public function test_new_product_imports_default_to_available(): void
    {
        Storage::fake('local');
        $user = $this->admin();
        $vendor = $this->vendor()->vendor;
        $this->assertNotContains('available', CatalogueWorkbook::columns('new', false));
        $this->assertNotContains('available', CatalogueWorkbook::columns('new', true));
        $this->assertContains('available', CatalogueWorkbook::columns('light', false));
        $columns = CatalogueWorkbook::columns('new', false);
        $older = $columns;
        array_splice($older, array_search('stock_quantity', $older) + 1, 0, ['available']);
        $input = $this->complete();
        unset($input['available']);
        $validate = function (array $columns, array $values) use ($user, $vendor, $input) {
            $rows = array_map(fn ($value) => array_map(fn ($column) => (['sku' => 'A'.$value, 'vendor_sku' => 'V'.$value, 'available' => $value] + $input)[$column] ?? null, $columns), $values);
            $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns, ...$rows]]);
            Storage::disk('local')->put('import.xlsx', file_get_contents($path));
            unlink($path);
            $batch = ProductImportBatch::create([
                'uploaded_by' => $user->id, 'target_vendor_id' => $vendor->id, 'kind' => 'new', 'version' => CatalogueWorkbook::VERSION,
                'filename' => 'import.xlsx', 'file_path' => 'import.xlsx', 'checksum' => hash('sha256', implode($columns)), 'status' => 'uploaded', 'mode' => 'partial',
            ]);
            app(CatalogueImport::class)->validateFile($batch);

            return $batch->refresh();
        };

        $batch = $validate($columns, ['x']);
        $this->assertSame('ready', $batch->status);
        app(CatalogueImport::class)->process($batch);
        $this->assertDatabaseHas('products', ['sku' => 'Ax', 'available' => true]);

        $rows = $validate($older, ['', '48', '1', '0', 'maybe'])->rows()->orderBy('number')->get();
        $this->assertSame([true, true, true, false], $rows->take(4)->map(fn ($row) => $row->comparison['available']['new'])->all());
        $this->assertArrayHasKey('available', $rows[4]->errors);
    }

    public function test_products_with_orders_cannot_be_deleted_but_reviewed_vendor_products_can(): void
    {
        $this->actingAs($this->admin());
        $vendor = $this->vendor()->vendor;
        $data = $this->complete(['vendor_id' => $vendor->id]);
        $used = $this->postJson(self::ADMIN.'/products', ['sku' => 'USED', 'vendor_sku' => 'U'] + $data)->assertCreated()->json('id');
        $free = $this->postJson(self::ADMIN.'/products', ['sku' => 'FREE', 'vendor_sku' => 'F'] + $data)->assertCreated()->json('id');
        ProductChangeRequest::create(['product_id' => $free, 'vendor_id' => $vendor->id, 'submitted_by' => $vendor->user_id,
            'kind' => 'update', 'existing_values' => [], 'proposed_values' => []]);
        $buyer = User::factory()->create();
        $company = \App\Models\Company::forceCreate(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        \App\Models\Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'DEL-1', 'department' => 'Ops', 'delivery_address' => 'Riyadh',
            'subtotal' => 1, 'total' => 1, 'tax' => 0, 'status' => 'pending'])->items()->create(['product_id' => $used, 'name' => 'Paper', 'quantity' => 1, 'price' => 1]);

        $this->deleteJson(self::ADMIN.'/products/selected', ['ids' => [$used, $free]])->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', __('product-workflow.bulk_delete_unavailable', ['products' => 'USED']));
        $this->assertDatabaseCount('products', 2);
        $this->deleteJson(self::ADMIN.'/products/selected', ['ids' => [$free]])->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $free]);
        $this->assertDatabaseHas('admin_actions', ['action' => 'product.deleted']);
    }

    public function test_rows_can_be_removed_from_a_checked_import(): void
    {
        Bus::fake();
        Storage::fake('local');
        $vendor = $this->vendor()->vendor;
        $columns = CatalogueWorkbook::columns('new', false);
        $input = $this->complete();
        $row = fn (array $extra) => array_map(fn ($column) => ($extra + $input)[$column] ?? null, $columns);
        $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns,
            $row(['sku' => 'GOOD', 'vendor_sku' => 'G']), $row(['sku' => 'BAD-1', 'vendor_sku' => 'B1', 'unit_id' => 999]), $row(['sku' => 'BAD-2', 'vendor_sku' => 'B2', 'unit_id' => 999])]]);
        $upload = fn () => $this->postJson(self::ADMIN.'/imports', [
            'kind' => 'new', 'vendor_id' => $vendor->id, 'file' => new UploadedFile($path, 'products.xlsx', null, null, true),
        ]);
        $validate = fn (int $id) => (new RunCatalogueImport($id, 'validate'))->handle(app(CatalogueImport::class));
        try {
            $admin = $this->admin();
            $this->actingAs($admin);
            $id = $upload()->assertAccepted()->json('id');
            $url = self::ADMIN.'/imports/'.$id;
            $validate($id);
            $bad = $this->getJson($url)->assertJsonPath('batch.failed', 2)->assertOk()->collect('rows.data')->where('status', 'invalid')->pluck('id')->values()->all();
            $this->actingAs($this->admin())->postJson($url.'/remove-rows', ['ids' => $bad])->assertForbidden();
            $this->actingAs($admin)->postJson($url.'/remove-rows', ['ids' => $bad])->assertOk()
                ->assertJsonPath('status', 'ready')->assertJsonPath('total', 1)->assertJsonPath('failed', 0);

            $upload()->assertOk()->assertJsonPath('id', $id);
            $validate($id);
            $good = ProductImportBatch::findOrFail($id)->rows()->where('status', 'valid')->value('id');
            $this->postJson($url.'/remove-rows', ['ids' => [$good]])->assertOk()->assertJsonPath('status', 'validation_failed')->assertJsonPath('total', 2);
            $rest = $this->getJson($url)->collect('rows.data')->where('status', 'invalid')->pluck('id')->values()->all();
            $this->postJson($url.'/remove-rows', ['ids' => $rest])->assertOk()->assertJsonPath('status', 'cancelled')->assertJsonPath('total', 0);
            $this->postJson($url.'/remove-rows', ['ids' => $rest])->assertUnprocessable();
        } finally {
            unlink($path);
        }
    }

    public function test_rows_with_errors_can_be_corrected_in_the_popup(): void
    {
        Bus::fake();
        Storage::fake('local');
        $vendor = $this->vendor()->vendor;
        $columns = CatalogueWorkbook::columns('new', false);
        $input = $this->complete();
        $row = fn (array $extra) => array_map(fn ($column) => ($extra + $input)[$column] ?? null, $columns);
        $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns,
            $row(['sku' => 'GOOD', 'vendor_sku' => 'G']), $row(['sku' => 'BAD-1', 'vendor_sku' => 'B1', 'price' => '12.345']), $row(['sku' => 'BAD-2', 'vendor_sku' => 'B2', 'unit_id' => 999])]]);
        $run = fn (int $id, string $step) => (new RunCatalogueImport($id, $step))->handle(app(CatalogueImport::class));
        try {
            $admin = $this->admin();
            $id = $this->actingAs($admin)->postJson(self::ADMIN.'/imports', [
                'kind' => 'new', 'vendor_id' => $vendor->id, 'file' => new UploadedFile($path, 'products.xlsx', null, null, true),
            ])->assertAccepted()->json('id');
            $url = self::ADMIN.'/imports/'.$id;
            $run($id, 'validate');
            [$first, $second] = $this->getJson($url)->assertOk()->collect('rows.data')->where('status', 'invalid')->pluck('id')->values()->all();
            $good = ProductImportBatch::findOrFail($id)->rows()->where('status', 'valid')->value('id');

            $this->actingAs($this->admin())->postJson("$url/rows/$first", ['input' => ['price' => '1']])->assertForbidden();
            $this->actingAs($admin)->postJson("$url/rows/$first", ['input' => ['price' => 'abc']])->assertOk()
                ->assertJsonPath('row.status', 'invalid')->assertJsonPath('row.input.price', 'abc')->assertJsonStructure(['row' => ['errors' => ['price']]]);
            $this->postJson("$url/rows/$first", ['input' => ['price' => '69.60', 'sku' => 'GOOD']])->assertOk()->assertJsonStructure(['row' => ['errors' => ['sku']]]);
            $this->postJson("$url/rows/$first", ['input' => ['sku' => 'FIXED-1', 'vendor_id' => '999']])->assertOk()->assertJsonPath('row.status', 'valid');
            // A corrected row stays editable until it is added.
            $this->postJson("$url/rows/$first", ['input' => ['price' => '69.6x']])->assertOk()->assertJsonPath('row.status', 'invalid');
            $this->postJson("$url/rows/$first", ['input' => ['price' => '69.60']])->assertOk()->assertJsonPath('row.status', 'valid');
            $this->getJson($url)->assertJsonPath('batch.status', 'ready')->assertJsonPath('batch.failed', 1);

            // A repeated SKU settles by itself once the other row changes.
            $this->postJson("$url/rows/$second", ['input' => ['sku' => 'FIXED-1', 'unit_id' => (string) $input['unit_id']]])->assertOk()->assertJsonStructure(['row' => ['errors' => ['sku']]]);
            $this->postJson("$url/rows/$first", ['input' => ['sku' => 'OTHER']])->assertOk()->assertJsonPath('rechecked.0.id', $second)->assertJsonPath('rechecked.0.status', 'valid');
            $this->postJson("$url/rows/$second", ['input' => ['sku' => 'BAD-2', 'unit_id' => '999']])->assertOk()->assertJsonPath('row.status', 'invalid');
            $this->postJson("$url/rows/$first", ['input' => ['sku' => 'FIXED-1']])->assertOk()->assertJsonPath('row.status', 'valid');
            $this->assertCount(3, $this->getJson($url.'?all=1')->json('rows.data'));

            $this->postJson($url.'/confirm', ['mode' => 'partial'])->assertAccepted();
            $run($id, 'process');
            $this->getJson($url)->assertJsonPath('batch.status', 'partial')->assertJsonPath('batch.successful', 2);
            $fixed = Product::where('sku', 'FIXED-1')->firstOrFail();
            $this->assertSame([6960, $vendor->id], [(int) $fixed->price, (int) $fixed->vendor_id]);

            $this->postJson("$url/rows/$good", ['input' => ['price' => '1']])->assertUnprocessable();
            $this->postJson("$url/rows/$second", ['input' => ['unit_id' => (string) $input['unit_id']]])->assertOk()->assertJsonPath('row.status', 'valid');
            $this->getJson($url)->assertJsonPath('batch.status', 'ready')->assertJsonPath('batch.finished_at', null);
            $this->postJson($url.'/confirm', ['mode' => 'partial'])->assertAccepted();
            $run($id, 'process');
            $this->getJson($url)->assertJsonPath('batch.status', 'completed')->assertJsonPath('batch.successful', 3)->assertJsonPath('batch.failed', 0);
            $this->assertSame(3, Product::whereIn('sku', ['GOOD', 'FIXED-1', 'BAD-2'])->count());
        } finally {
            unlink($path);
        }
    }

    public function test_calculated_excel_numbers_are_read_as_shown(): void
    {
        $path = CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], CatalogueWorkbook::columns('new', false), ['A']]]);
        $zip = new \ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('</sheetData>',
            '<row r="4"><c r="A4" t="inlineStr"><is><t>1.50</t></is></c><c r="L4"><v>57.999999999999993</v></c><c r="M4"><v>69.599999999999994</v></c><c r="O4"><v>1.2E2</v></c><c r="R4"><v>12.345</v></c></row></sheetData>', $sheet));
        $zip->close();
        try {
            $data = iterator_to_array(CatalogueWorkbook::rows($path, 'new', false))[4][0];
            $this->assertSame(['1.50', '58', '69.6', '120', '12.345'], array_values($data));
        } finally {
            unlink($path);
        }
    }

    public function test_import_files_are_limited_to_100_products(): void
    {
        $columns = CatalogueWorkbook::columns('new', false);
        $file = fn (int $count) => CatalogueWorkbook::write(['Products' => [['Template', 'MUWRID-1:new'], $columns,
            ...array_map(fn ($number) => ['S'.$number], range(1, $count))]]);
        $allowed = $file(100);
        $tooMany = $file(101);
        try {
            $this->assertCount(100, iterator_to_array(CatalogueWorkbook::rows($allowed, 'new', false)));
            $this->expectExceptionMessage(__('product-workflow.import_too_many', ['max' => 100]));
            iterator_to_array(CatalogueWorkbook::rows($tooMany, 'new', false));
        } finally {
            unlink($allowed);
            unlink($tooMany);
        }
    }

    public function test_viewing_a_stalled_import_picks_it_up_again(): void
    {
        Bus::fake();
        $user = $this->admin();
        $batch = ProductImportBatch::create([
            'uploaded_by' => $user->id, 'kind' => 'new', 'version' => CatalogueWorkbook::VERSION,
            'filename' => 'products.xlsx', 'file_path' => 'catalogue-imports/products.xlsx', 'checksum' => str_repeat('a', 64), 'status' => 'uploaded',
        ]);
        $url = self::ADMIN.'/imports/'.$batch->id;
        $this->actingAs($user)->getJson($url)->assertOk();
        Bus::assertNotDispatchedAfterResponse(RunCatalogueImport::class);
        $this->travel(31)->seconds();
        $this->getJson($url)->assertOk();
        $this->getJson($url)->assertOk();
        Bus::assertDispatchedAfterResponseTimes(RunCatalogueImport::class, 1);

        $batch->update(['status' => 'processing']);
        $this->travel(121)->seconds();
        $this->getJson($url)->assertOk();
        Bus::assertDispatchedAfterResponse(fn (RunCatalogueImport $job) => $job->phase === 'process');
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
