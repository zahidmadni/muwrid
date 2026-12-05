<?php

namespace Tests\Feature;

use App\Models\CatalogBrand;
use App\Models\CatalogCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Support\SkuBarcode;
use App\Support\SkuLabelLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkuBarcodeTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/catalog/sku-barcodes';

    private function admin(): User
    {
        $user = User::factory()->create();
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function product(string $sku, array $overrides = []): Product
    {
        return Product::create($overrides + [
            'name' => '', 'translations' => ['en' => ['name' => 'Translated product'], 'ar' => ['name' => 'منتج مترجم']],
            'sku' => $sku, 'barcode' => null, 'category' => 'Stationery', 'description' => 'Office',
            'price' => 500, 'unit' => 'piece', 'illustration' => 'box', 'color' => '#EDF2EA', 'active' => true,
        ]);
    }

    public function test_barcode_workspace_filters_localizes_and_limits_access(): void
    {
        $brand = CatalogBrand::create(['translations' => ['en' => ['name' => 'Brand', 'slug' => 'brand']]]);
        $category = CatalogCategory::create(['translations' => ['en' => ['name' => 'Category', 'slug' => 'category']]]);
        $matching = $this->product('DEMO-LP15261', ['brand_id' => $brand->id, 'primary_category_id' => $category->id, 'barcode' => '6281234567890']);
        $this->product('OTHER', ['active' => false]);

        $this->actingAs(User::factory()->create())->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->admin())->get(self::URL)->assertOk()->assertSee('sku-barcode-workspace', false);
        $query = http_build_query(['q' => $matching->barcode, 'brand' => $brand->id, 'category' => $category->id, 'status' => 'active']);
        $this->getJson(self::URL.'?'.$query)->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.name', 'Translated product')
            ->assertJsonPath('data.0.barcode', SkuBarcode::encode($matching->sku));
        $this->getJson('/ar/catalog/sku-barcodes?q=DEMO-LP15261')->assertOk()->assertJsonPath('data.0.name', 'منتج مترجم');
        $this->getJson(self::URL.'?q=Translated')->assertOk()->assertJsonPath('total', 2);
    }

    public function test_print_layout_supports_thermal_and_a4_copies_and_rejects_unreadable_labels(): void
    {
        $one = $this->product('Mawrid-12345');
        $other = $this->product('OTHER-789');
        $this->actingAs($this->admin());
        $settings = SkuLabelLayout::DEFAULTS;
        $thermal = $this->postJson(self::URL.'/print', [
            'scope' => 'selected', 'ids' => [$one->id],
            'settings' => array_replace($settings, ['paper' => 'thermal', 'width' => 60, 'height' => 40, 'show_logo' => true]),
            'copies' => [$one->id => 3],
        ])->assertOk()->streamedContent();
        $this->assertStringContainsString('size: 60mm 40mm', $thermal);
        $this->assertSame(3, substr_count($thermal, '<section class="sheet">'));
        $this->assertSame(3, substr_count($thermal, 'aria-label="Mawrid-12345"'));
        $this->assertStringContainsString('logo2.webp', $thermal);
        $this->assertStringNotContainsString($other->sku, $thermal);

        $a4 = $this->postJson(self::URL.'/print', [
            'scope' => 'matching', 'filters' => ['status' => 'active'], 'settings' => $settings,
        ])->assertOk()->streamedContent();
        $this->assertStringContainsString('size: 210mm 297mm', $a4);
        $this->assertSame(1, substr_count($a4, '<section class="sheet">'));
        $this->assertStringContainsString($one->sku, $a4);
        $this->assertStringContainsString($other->sku, $a4);

        $this->postJson(self::URL.'/print', [
            'scope' => 'selected', 'ids' => [$one->id],
            'settings' => array_replace($settings, ['width' => 25]),
        ])->assertUnprocessable()->assertJsonValidationErrors('settings');
        $this->postJson(self::URL.'/print', [
            'scope' => 'selected', 'ids' => [$one->id],
            'settings' => array_replace($settings, ['height' => 20, 'barcode_height' => 18]),
        ])->assertUnprocessable()->assertJsonValidationErrors('settings');

        $csv = $this->postJson(self::URL.'/export', ['scope' => 'selected', 'ids' => [$one->id]])
            ->assertOk()->assertDownload('mawrid-skus.csv')->streamedContent();
        $this->assertStringContainsString($one->sku, $csv);
        $this->assertStringNotContainsString($other->sku, $csv);
    }

    public function test_code_128_has_the_expected_start_checksum_stop_and_quiet_zones(): void
    {
        $barcode = SkuBarcode::encode('A');
        // Start B (104), A (33), checksum (34), stop (106).
        $this->assertSame(66, $barcode['width']);
        $this->assertSame([[10, 2], [13, 1], [16, 1], [21, 1], [23, 1], [27, 2],
            [32, 1], [36, 1], [38, 2], [43, 2], [48, 3], [52, 1], [54, 2]], $barcode['bars']);
        $this->assertNull(SkuBarcode::encode('رمز'));
    }
}
