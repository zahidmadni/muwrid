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

class VendorPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->freezeSecond();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'SHARED-PICKUP',
            'status' => 'processing', 'department' => 'Ops', 'delivery_address' => 'Buyer private', 'subtotal' => 7000, 'tax' => 0, 'total' => 7000]);
        $owners = User::factory()->count(2)->create();
        foreach ($owners as $i => $owner) {
            $vendor = $owner->vendor()->create(['name_en' => "Store $i", 'name_ar' => "متجر $i", 'mobile' => "050123456$i",
                'address' => "Warehouse $i", 'latitude' => 24.725, 'longitude' => 46.675, 'premises_photo' => 'photo.png', 'pickup_sla_minutes' => 90]);
            $product = Product::create(['vendor_id' => $vendor->id, 'name' => "Product $i", 'sku' => "SKU-$i", 'category' => 'Paper',
                'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue',
                'units_per_carton' => 3, 'weight_kg' => 1.5, 'length_cm' => 20, 'width_cm' => 15, 'height_cm' => 12]);
            $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'price' => 1000, 'quantity' => 4]);
            $order->procurements()->create(['vendor_id' => $vendor->id, 'reason' => 'approved', 'closed_at' => now()]);
        }

        return [$order, $owners[0], $owners[1], $admin, $buyer];
    }

    public function test_scoring_and_vendor_boundaries(): void
    {
        [$order,$owner,$other,$admin] = $this->fixture();
        $task = $order->procurements()->where('vendor_id', $owner->vendor->id)->firstOrFail();
        $task->update(['created_at' => now()->subHours(36)]);
        $url = '/en/vendors/'.$owner->vendor->id;
        $this->actingAs($admin)->get($url)->assertOk()->assertViewHas('performance', fn ($p) => $p['score'] === null && $p['count'] === 1);
        $review = ['procurement_id' => $task->id, 'accepted_at' => now(config('procurement.timezone'))->subHours(34)->format('Y-m-d\TH:i'), 'ready_at' => now(config('procurement.timezone'))->subHours(14)->format('Y-m-d\TH:i'), 'accepted' => 4, 'fulfilled' => 3, 'received' => 4, 'correct' => 3, 'rejected' => 1, 'issues' => 1, 'resolved' => 0];
        $this->put('/en/vendors/'.$other->vendor->id.'/performance/review', $review)->assertNotFound();
        $this->put($url.'/performance/review', ['accepted' => 5] + $review)->assertSessionHasErrors('accepted');
        $this->put($url.'/performance/review', $review)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertViewHas('performance', fn ($p) => $p['score'] == 82.5);
        $this->get('/ar/vendors/'.$owner->vendor->id)->assertOk()->assertSee('أداء المورد');
        $settings = ['response_hours' => '1', 'preparation_hours' => '10', 'weights' => VendorPerformance::WEIGHTS];
        $settings['weights']['accuracy'] = 10;
        $this->put($url.'/performance', $settings)->assertSessionHasErrors('weights');
        $settings['weights']['fulfilment'] = 30;
        $this->put($url.'/performance', $settings)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertViewHas('performance', fn ($p) => $p['score'] == 37.5);
        $this->actingAs($owner)->put($url.'/performance', $settings)->assertForbidden();
    }
}
