<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\User;
use App\Notifications\PickupUpdate;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CourierPickupTest extends TestCase
{
    use RefreshDatabase;

    /** A courier created the way "Add employee" does it: the seeded Courier permission set. */
    private function courier(string $email = 'courier@example.test'): User
    {
        $courier = User::factory()->create(['email' => $email, 'password' => 'SecurePass123']);
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $courier->assignRole(Role::where(['name' => 'Courier', 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
        setPermissionsTeamId(null);

        return $courier->fresh();
    }

    /** @return array{PickupTask, User, User, User} */
    private function pickup(bool $assign = true): array
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'COURIER-ORDER',
            'status' => 'processing', 'department' => 'Ops', 'delivery_address' => 'Buyer private', 'subtotal' => 4000, 'tax' => 0, 'total' => 4000]);
        $owner = User::factory()->create();
        $vendor = $owner->vendor()->create(['name_en' => 'Store', 'name_ar' => 'متجر', 'mobile' => '0501234567',
            'address' => 'Warehouse street', 'latitude' => 24.7, 'longitude' => 46.6, 'pickup_sla_minutes' => 60]);
        $product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Paper', 'sku' => 'SKU-C', 'category' => 'Paper',
            'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue']);
        $item = $order->items()->create(['product_id' => $product->id, 'name' => 'Paper', 'price' => 1000, 'quantity' => 4]);
        $order->procurements()->create(['vendor_id' => $vendor->id, 'reason' => 'approved', 'closed_at' => now()]);
        $this->actingAs($owner)->post('/en/orders/'.$order->id.'/pickups', ['revision' => 0, 'quantities' => [$item->id => 4]])->assertRedirect();
        $pickup = PickupTask::sole();
        $courier = $this->courier();
        if ($assign) {
            $this->actingAs($admin)->patch('/en/pickups/'.$pickup->id.'/assignment', ['assignee' => 'courier', 'courier_id' => $courier->id])->assertRedirect();
        }

        return [$pickup->fresh(), $courier, $admin, $owner];
    }

    public function test_courier_lands_on_pickups_with_courier_navigation_and_logout(): void
    {
        $courier = $this->courier();
        $this->assertTrue($courier->canAccessPlatform());
        $this->assertTrue($courier->isCourier());

        $this->post('/en/login', ['email' => $courier->email, 'password' => 'SecurePass123'])->assertRedirect('/en/dashboard');
        $this->get('/en/dashboard')->assertRedirect('/en/pickups');
        $this->get('/en/pickups')->assertOk()
            ->assertSee(__('pickups.my_pickups'))
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee(route('admin.account-settings'), false)
            ->assertDontSee('Your account has no workspace.');
        $this->get('/en/notifications')->assertOk();
        $this->get('/en/account-settings')->assertOk();
        foreach (['/en/users', '/en/vendors', '/en/orders', '/en/admin-dashboard/data', '/en/permission-sets'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_no_workspace_page_always_offers_logout(): void
    {
        $lost = User::factory()->create();
        $this->actingAs($lost)->get('/en/dashboard')->assertForbidden()
            ->assertSee('Your account has no workspace.')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_courier_accepts_picks_up_and_delivers_with_photo_proof(): void
    {
        [$pickup, $courier, $admin, $owner] = $this->pickup();
        $url = '/en/pickups/'.$pickup->id;
        $this->actingAs($courier)->get($url)->assertOk()->assertSee(__('pickups.courier.accept'))->assertSee('0501234567');
        $this->post($url.'/picked-up', ['photo' => UploadedFile::fake()->image('goods.jpg')])->assertConflict();
        $this->post($url.'/accept')->assertRedirect();
        $this->assertSame('accepted', $pickup->fresh()->status);
        $this->get($url)->assertOk()->assertSee('capture="environment"', false);

        $this->post($url.'/picked-up', ['note' => 'No photo'])->assertSessionHasErrors('photo', null, 'pickupPickedUp');
        $this->post($url.'/picked-up', ['photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo', null, 'pickupPickedUp');
        $this->post($url.'/picked-up', ['photo' => UploadedFile::fake()->image('goods.jpg'), 'note' => '4 boxes'])->assertRedirect();
        $pickup->refresh();
        $this->assertSame('picked_up', $pickup->status);
        $this->assertNotNull($pickup->picked_up_at);
        $proof = $pickup->events()->where('type', 'picked_up')->sole();
        Storage::disk('local')->assertExists($proof->photo_path);
        $this->assertStringStartsWith('pickup-proof/'.$pickup->id.'/', $proof->photo_path);

        $this->post($url.'/delivered', [])->assertSessionHasErrors('photo', null, 'pickupDelivered');
        $this->post($url.'/delivered', ['photo' => UploadedFile::fake()->image('handover.jpg')])->assertRedirect('/en/pickups');
        $pickup->refresh();
        $this->assertSame('delivered', $pickup->status);
        $this->assertNotNull($pickup->delivered_at);
        $this->assertSame('delivered', $pickup->procurement->fulfillment_status);
        $this->post($url.'/delivered', ['photo' => UploadedFile::fake()->image('again.jpg')])->assertConflict();
        $this->assertSame(['assigned', 'accepted', 'picked_up', 'delivered'], $pickup->events()->pluck('type')->all());

        $photo = $url.'/events/'.$proof->id.'/photo';
        $this->get($photo)->assertOk();
        $this->actingAs($owner)->get($photo)->assertForbidden();
        $other = $this->courier('other@example.test');
        $this->actingAs($other)->get($photo)->assertForbidden();
        $this->actingAs($admin)->get($photo)->assertOk();
        $this->get($url)->assertOk()->assertSee(__('pickups.timeline.title'))->assertSee('4 boxes')->assertSee(__('pickups.timeline.photo'));

        $events = $admin->notifications()->where('type', PickupUpdate::class)->get()->pluck('data.event')->sort()->values()->all();
        $this->assertSame(['delivered', 'picked_up'], $events);
        $this->get('/en/notifications')->assertOk()->assertSee(__('pickups.notify.delivered_title', ['number' => $pickup->number]));
    }

    public function test_only_the_assigned_courier_can_act(): void
    {
        [$pickup, $courier, $admin, $owner] = $this->pickup();
        $other = $this->courier('other@example.test');
        $this->actingAs($other)->post('/en/pickups/'.$pickup->id.'/accept')->assertForbidden();
        $this->actingAs($admin)->post('/en/pickups/'.$pickup->id.'/accept')->assertForbidden();
        $this->actingAs($owner)->post('/en/pickups/'.$pickup->id.'/accept')->assertForbidden();
        $this->assertSame('assigned', $pickup->fresh()->status);
    }

    public function test_courier_rejects_with_a_reason(): void
    {
        [$pickup, $courier, $admin] = $this->pickup();
        $url = '/en/pickups/'.$pickup->id;
        $this->actingAs($courier)->post($url.'/reject', [])->assertSessionHasErrors('reason', null, 'pickupReject');
        $this->post($url.'/reject', ['reason' => 'other'])->assertSessionHasErrors('note', null, 'pickupReject');
        $this->post($url.'/reject', ['reason' => 'too_far'])->assertRedirect('/en/pickups');
        $pickup->refresh();
        $this->assertSame('unassigned', $pickup->status);
        $this->assertNull($pickup->courier_id);
        $this->assertSame('too_far', $pickup->events()->where('type', 'rejected')->sole()->reason);
        $this->get($url)->assertNotFound();
        $this->assertSame('rejected', $admin->notifications()->where('type', PickupUpdate::class)->sole()->data['event']);
    }

    public function test_problem_and_reassignment_request_flag_the_pickup_until_admin_reassigns(): void
    {
        [$pickup, $courier, $admin] = $this->pickup();
        $url = '/en/pickups/'.$pickup->id;
        $this->actingAs($courier)->post($url.'/accept')->assertRedirect();

        $this->post($url.'/reassignment', [])->assertSessionHasErrors('note', null, 'pickupReassign');
        $this->post($url.'/reassignment', ['note' => 'Car in the garage tomorrow'])->assertRedirect();
        $this->assertNotNull($pickup->fresh()->reassign_requested_at);
        $this->assertSame('accepted', $pickup->fresh()->status);
        $this->post($url.'/reassignment', ['note' => 'Again'])->assertConflict();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Car in the garage tomorrow')->assertSee(__('pickups.alert.fix'));

        $this->actingAs($courier)->post($url.'/problem', ['reason' => 'other'])->assertSessionHasErrors('note', null, 'pickupProblem');
        $this->post($url.'/problem', ['reason' => 'goods_not_ready', 'photo' => UploadedFile::fake()->image('shelf.jpg')])->assertRedirect();
        $pickup->refresh();
        $this->assertSame('exception', $pickup->status);
        $this->assertSame('goods_not_ready', $pickup->exception_reason);
        $this->get($url)->assertOk();
        $this->post($url.'/problem', ['reason' => 'no_show'])->assertConflict();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee(__('pickups.problems.goods_not_ready'));

        $this->patch($url.'/assignment', ['assignee' => 'courier', 'courier_id' => $courier->id])->assertRedirect();
        $pickup->refresh();
        $this->assertSame('assigned', $pickup->status);
        $this->assertNull($pickup->exception_reason);
        $this->assertNull($pickup->reassign_requested_at);
        $this->assertEqualsCanonicalizing(['reassign_requested', 'exception'], $admin->notifications()->where('type', PickupUpdate::class)
            ->get()->pluck('data.event')->all(), 'Both notices sent in the same second: order is not stable');
    }
}
