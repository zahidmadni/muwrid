<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Procurement;
use App\Models\Product;
use App\Models\User;
use App\Services\BuyerOrderPricing;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VendorHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_vendor_page_shows_paginated_history_tabs(): void
    {
        config(['procurement.whatsapp.enabled' => false]);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addDay()]);
        $buyer = User::factory()->create(['company_id' => $company->id, 'name' => 'Secret Buyer']);
        $vendor = User::factory()->create()->vendor()->create(['name_en' => 'Vendor', 'name_ar' => 'مورد', 'mobile' => '0500000001']);
        $product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Item', 'sku' => 'SKU-H', 'category' => 'Paper', 'unit' => 'box',
            'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
        foreach (range(1, 12) as $i) {
            $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => sprintf('HIST-%02d', $i),
                'department' => 'Sales', 'delivery_address' => 'Riyadh', 'subtotal' => 1000, 'total' => 1000, 'tax' => 0, 'status' => 'pending']);
            DB::transaction(fn () => app(BuyerOrderPricing::class)->saveItems($order, [
                ['id' => $product->id, 'product' => ['name' => 'Item', 'basePrice' => 1000], 'quantity' => 1, 'promotion' => ['offers' => []]],
            ], $buyer));
        }
        $first = Procurement::orderBy('id')->first();
        $this->actingAs($vendor->account)->post('/en/procurements/'.$first->id.'/cancel', ['reason' => 'other', 'note' => 'Supplier closed for Eid'])->assertRedirect();

        $admin = User::factory()->create(['name' => 'Ops Lead']);
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->patchJson('/en/vendors/status', ['ids' => [$vendor->id], 'status' => 'suspended'])->assertNoContent();

        $url = '/en/vendors/'.$vendor->id;
        $this->get($url)->assertOk()->assertSee(__('vendors.log.title'))->assertSee('PR-000012')->assertDontSee('PR-000001')
            ->assertSee('history_page=2', false);
        $this->get($url.'?history=procurements&history_page=2')->assertOk()->assertSee('PR-000001');
        $this->get($url.'?history=cancellations')->assertOk()->assertSee('Supplier closed for Eid')->assertSee(e($vendor->account->name));
        $this->get($url.'?history=notifications')->assertOk()->assertSee(__('procurement.new'))->assertSee(__('vendors.log.states.app_only'));
        $this->get($url.'?history=changes')->assertOk()->assertSee(__('vendors.log.actions.vendor_updated'))
            ->assertSee('Status')->assertSee('active')->assertSee('suspended')->assertSee('Ops Lead');
        $this->get($url.'?history=pickups')->assertOk()->assertSee(__('vendors.log.empty'));
        $this->get($url.'?history=returns')->assertOk();
        $this->get('/ar'.substr($url, 3).'?history=changes')->assertOk()->assertSee(__('vendors.log.title', [], 'ar'));
        $this->get($url.'?history=bogus')->assertOk()->assertSee('PR-000012');
        $this->get($url)->assertDontSee('Secret Buyer');
    }
}
