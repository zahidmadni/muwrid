<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_units_are_localized_assignable_and_protected_from_deletion(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/en/catalog/units')->assertForbidden();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin);
        $unit = ['translations' => ['en' => ['name' => 'Carton'], 'ar' => ['name' => 'كرتون']], 'active' => true, 'sort_order' => 3];
        $id = $this->postJson('/ar/catalog/units', $unit)->assertCreated()->assertJsonPath('data.name', 'كرتون')->json('data.id');
        $this->getJson('/en/catalog/units/options?q=Carton')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->get('/ar/catalog/units')->assertOk()->assertSee('الوحدات')->assertSee('dir="rtl"', false);
        $product = [
            'name' => 'Paper', 'category' => 'Office', 'sku' => 'UNIT-001', 'description' => 'Supply',
            'price' => '1.00', 'color' => '#EDF2EA', 'illustration' => 'paper', 'active' => true, 'unit_id' => $id,
        ];
        $productId = $this->postJson('/ar/products', $product)->assertCreated()
            ->assertJsonPath('data.catalog_unit.name', 'كرتون')->assertJsonPath('data.unit', 'Carton')->json('data.id');
        $this->getJson("/en/products?unit_id={$id}&related=1")->assertOk()
            ->assertJsonPath('data.0.id', $productId)->assertJsonPath('meta.per_page', 8);
        $this->deleteJson("/en/catalog/units/{$id}")->assertUnprocessable()->assertJsonValidationErrors('record');
        $this->putJson("/en/catalog/units/{$id}", array_replace($unit, ['sort_order' => 5]))->assertOk()->assertJsonPath('data.sort_order', 5);
        $this->patchJson('/en/catalog/units/bulk-status', ['ids' => [$id], 'active' => false])->assertNoContent();
        $this->putJson("/en/products/{$productId}", array_replace($product, ['unit_id' => null, 'unit' => 'Carton of six']))
            ->assertOk()->assertJsonPath('data.unit_id', null)->assertJsonPath('data.unit', 'Carton of six');
        $this->deleteJson("/en/catalog/units/{$id}")->assertNoContent();
        $this->assertSoftDeleted('catalog_units', ['id' => $id]);
        $this->getJson('/en/catalog/units/options')->assertJsonCount(0, 'data');
        $this->postJson('/en/products', array_replace($product, ['sku' => 'UNIT-DELETED']))
            ->assertUnprocessable()->assertJsonValidationErrors('unit_id');
    }

    public function test_existing_pack_size_labels_are_backfilled_without_rewriting_products(): void
    {
        $migration = require database_path('migrations/2026_11_30_000002_add_catalog_units.php');
        $migration->down();
        $record = Product::create([
            'name' => 'Paper', 'category' => 'Office', 'sku' => 'UNIT-LEGACY', 'description' => 'Supply', 'price' => 100,
            'unit' => 'Box of 12', 'color' => '#EDF2EA', 'illustration' => 'paper', 'active' => true,
        ]);

        $migration->up();
        (require database_path('migrations/2026_11_30_000006_add_soft_deletes_to_catalog_units.php'))->up();

        $this->assertSame('Box of 12', $record->fresh()->unit);
        $this->assertSame('Box of 12', $record->fresh()->catalogUnit()->first()->catalogText('name'));
    }
}
