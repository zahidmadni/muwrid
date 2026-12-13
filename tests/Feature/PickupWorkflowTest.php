<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PickupWorkflowTest extends TestCase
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

    public function test_partial_pickups_are_scoped_and_idempotent(): void
    {
        [$order,$owner,$other,$admin,$buyer] = $this->fixture();
        $url = '/en/orders/'.$order->id;
        $post = $url.'/pickups';
        [$item,$foreign] = $order->items()->get();
        $data = ['revision' => 0, 'quantities' => [$item->id => 2], 'cartons' => 1, 'weight_kg' => 3, 'dimensions' => '20 × 15 × 12', 'instructions' => 'Gate B'];
        $this->actingAs($buyer)->post($post, $data)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Ready for Pickup');
        $this->post($post, ['revision' => 0, 'quantities' => [$foreign->id => 1]])->assertSessionHasErrors('quantities');
        $this->post($post, $data)->assertRedirect();
        $pickup = PickupTask::sole();
        $this->post($post, $data)->assertRedirect('/en/pickups/'.$pickup->id);
        $this->assertDatabaseCount('pickup_tasks', 1);
        $this->assertSame(sprintf('PU-%06d-01', $pickup->procurement_id), $pickup->number);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(2, $pickup->contents[0]['quantity']);
        $this->assertSame('partially_ready', $pickup->procurement->fulfillment_status);
        $this->assertTrue($pickup->due_at->equalTo(now()->addMinutes(90)));
        $this->get('/en/pickups/'.$pickup->id)->assertOk()->assertSee('Gate B')->assertSee('SKU-0')->assertDontSee('SKU-1')->assertDontSee('0501234560');
        $this->post($post, ['revision' => 0, 'quantities' => [$item->id => 1]])->assertConflict();
        $this->post($post, ['revision' => 1, 'quantities' => [$item->id => 3]])->assertSessionHasErrors('quantities');
        $data['revision'] = 1;
        $this->post($post, $data)->assertRedirect();
        $this->post($post, $data)->assertRedirect();
        $this->assertDatabaseCount('pickup_tasks', 2);
        $this->assertSame(2, $admin->notifications()->count());
        $this->assertSame('ready_for_pickup', $pickup->procurement->fresh()->fulfillment_status);
        $this->assertSame('processing', $order->fresh()->status);
        $this->get('/en/orders?queue=ready')->assertOk()->assertSee('SHARED-PICKUP');
        $this->get('/en/orders?queue=preparing')->assertOk()->assertDontSee('SHARED-PICKUP');
        $this->get($url)->assertOk()->assertDontSee('id="prepare-pickup"', false)->assertSee($pickup->number);
        $this->actingAs($other)->get('/en/orders?queue=preparing')->assertOk()->assertSee('SHARED-PICKUP');
        $this->get('/en/pickups/'.$pickup->id)->assertNotFound();
        $this->get('/en/pickups')->assertOk()->assertDontSee($pickup->number);
        $this->actingAs($admin)->get('/en/notifications')->assertOk()->assertSee($pickup->number);
        $this->get('/ar/pickups')->assertOk()->assertSee($pickup->number);
    }

    public function test_assignment_controls_mobile_and_private_photo_access(): void
    {
        [$order,$owner,$other,$admin,$buyer] = $this->fixture();
        Storage::fake('local')->put('photo.png', 'private-photo');
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $role = Role::create(['name' => 'Driver', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
        $role->syncPermissions(['admin.access', 'pickups.collect']);
        [$first,$second] = User::factory()->count(2)->create();
        $first->assignRole($role);
        $second->assignRole($role);
        setPermissionsTeamId(null);
        $this->actingAs($owner)->post('/en/orders/'.$order->id.'/pickups', [
            'revision' => 0, 'quantities' => [$order->items()->first()->id => 4],
        ])->assertRedirect();
        $pickup = PickupTask::sole();
        $url = '/en/pickups/'.$pickup->id;
        $this->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $first->id])->assertForbidden();
        $this->actingAs($first)->get('/en/dashboard')->assertRedirect('/en/pickups');
        $this->get($url)->assertNotFound();
        $this->get($url.'/photo')->assertNotFound();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee($first->name)->assertDontSee('0501234560');
        $this->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $buyer->id])->assertSessionHasErrors('courier_id');
        $this->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $first->id])->assertRedirect();
        $this->actingAs($first)->get($url)->assertOk()->assertSee('0501234560')->assertSee('Warehouse 0')
            ->assertSee('24.725')->assertSee('SKU-0')->assertDontSee('Buyer private')->assertDontSee('SKU-1');
        $this->get($url.'/photo')->assertOk()->assertStreamedContent('private-photo');
        $this->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $second->id])->assertForbidden();
        $this->actingAs($admin)->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $second->id])->assertRedirect();
        $this->actingAs($first)->get($url)->assertNotFound();
        $this->get($url.'/photo')->assertNotFound();
        $this->actingAs($second)->get($url)->assertOk()->assertSee('0501234560');
        $order->update(['status' => 'cancelled']);
        $this->get($url)->assertNotFound();
        $this->assertSame('cancelled', $pickup->fresh()->status);
    }

    public function test_unprepared_and_cancelled_orders_cannot_create_pickups(): void
    {
        [$order,$owner,$other,$admin] = $this->fixture();
        $this->actingAs($owner);
        $post = '/en/orders/'.$order->id.'/pickups';
        $data = ['revision' => 0, 'quantities' => [$order->items()->first()->id => 4]];
        foreach (['pending', 'cancelled', 'rejected', 'delivered'] as $status) {
            $order->update(['status' => $status]);
            $this->post($post, $data)->assertConflict();
        }
        $this->assertDatabaseCount('pickup_tasks', 0);
        $this->assertSame(0,$admin->notifications()->count());
    }
}
