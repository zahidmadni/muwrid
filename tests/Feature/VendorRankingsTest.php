<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\VendorPerformance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorRankingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendors_are_ranked_with_trend_rates_and_global_thresholds(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'RANK-1',
            'status' => 'processing', 'department' => 'Ops', 'delivery_address' => 'Buyer', 'subtotal' => 8000, 'tax' => 0, 'total' => 8000]);
        $vendors = [];
        foreach (['Alpha', 'Beta', 'Gamma'] as $i => $name) {
            $vendor = User::factory()->create()->vendor()->create(['name_en' => $name, 'name_ar' => $name, 'mobile' => "05012345$i$i"]);
            foreach ([true, false] as $available) {
                Product::create(['vendor_id' => $vendor->id, 'name' => "$name item", 'sku' => "SKU-$name-".(int) $available, 'category' => 'Paper',
                    'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue',
                    'approval_status' => 'approved', 'available' => $available]);
            }
            $order->items()->create(['product_id' => Product::where("vendor_id", $vendor->id)->value("id"), 'name' => $name, 'price' => 1000, 'quantity' => 4]);
            $vendors[$name] = $vendor;
        }
        $beta = $order->procurements()->create(['vendor_id' => $vendors['Beta']->id, 'reason' => 'approved', 'closed_at' => now()]);
        $beta->update(['created_at' => now()->subHours(36), 'requested_fulfillment_date' => now()->subDay()->toDateString()]);
        $this->actingAs($admin)->put('/en/vendors/'.$vendors['Beta']->id.'/performance/review', ['procurement_id' => $beta->id,
            'accepted_at' => now(config('procurement.timezone'))->subHours(34)->format('Y-m-d\TH:i'), 'ready_at' => now(config('procurement.timezone'))->subHours(14)->format('Y-m-d\TH:i'),
            'accepted' => 4, 'fulfilled' => 3, 'received' => 4, 'correct' => 3, 'rejected' => 1, 'issues' => 1, 'resolved' => 0])->assertSessionHasNoErrors();
        $order->procurements()->create(['vendor_id' => $vendors['Gamma']->id, 'cancelled_at' => now(), 'reason' => 'cancelled', 'cancel_reason' => 'delay']);

        $page = $this->get('/en/vendor-performance')->assertOk()->assertSee(__('performance.rankings.title'))->assertSee('<svg class="vr-spark"', false);
        $page->assertViewHas('rows', function ($rows) {
            $first = $rows->first();

            return $rows->pluck('vendor.name_en')->all() === ['Beta', 'Alpha', 'Gamma']
                && $first['score'] == 82.5 && $first['rating'] === 'good' && $first['trend'][5]['score'] == 82.5 && $first['trend'][0]['score'] === null
                && $first['availability'] == 50.0 && $first['sla'] === 0.0 && $first['cancellation'] === 0.0
                && $rows[2]['cancellation'] == 100.0 && $rows[1]['score'] === null;
        });
        $this->get('/ar/vendor-performance')->assertOk()->assertSee(__('performance.rankings.title', [], 'ar'));

        $settings = ['response_hours' => 6, 'preparation_hours' => 24, 'weights' => VendorPerformance::WEIGHTS,
            'thresholds' => ['excellent' => 80, 'good' => 60, 'at_risk' => 40]];
        $this->put('/en/vendor-performance/settings', ['thresholds' => ['excellent' => 50, 'good' => 60, 'at_risk' => 40]] + $settings)
            ->assertSessionHasErrors('thresholds.excellent', null, 'rankingSettings');
        $bad = $settings;
        $bad['weights']['damage'] = 50;
        $this->put('/en/vendor-performance/settings', $bad)->assertSessionHasErrors('weights', null, 'rankingSettings');
        $this->put('/en/vendor-performance/settings', $settings)->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/en/vendor-performance')->assertViewHas('rows', fn ($rows) => $rows->first()['rating'] === 'excellent');

        // A vendor's own weights still win over the global defaults.
        $own = ['response_hours' => '1', 'preparation_hours' => '10', 'weights' => ['fulfilment' => 30, 'accuracy' => 10] + VendorPerformance::WEIGHTS];
        $this->put('/en/vendors/'.$vendors['Beta']->id.'/performance', $own)->assertSessionHasNoErrors();
        $this->get('/en/vendor-performance')->assertSee(__('performance.rankings.own_weights'))
            ->assertViewHas('rows', fn ($rows) => $rows->firstWhere('vendor.name_en', 'Beta')['score'] == 37.5);

        $this->actingAs($vendors['Alpha']->account)->get('/en/vendor-performance')->assertForbidden();
        $this->put('/en/vendor-performance/settings', $settings)->assertForbidden();
    }
}
