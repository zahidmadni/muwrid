<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\ReceivingNote;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VendorReturn;
use App\Models\Warehouse;
use App\Notifications\VendorReturnUpdate;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorReturnsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private Product $product;

    private Order $order;

    private int $location;

    /** A completed receiving note with 1 damaged + 1 wrong unit in quarantine. */
    private function grn(): ReceivingNote
    {
        Storage::fake('local');
        $this->admin = User::factory()->create();
        app(PlatformAccess::class)->grant($this->admin);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $this->order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'RTN-ORDER',
            'status' => 'processing', 'department' => 'Ops', 'delivery_address' => 'Buyer', 'subtotal' => 4000, 'tax' => 0, 'total' => 4000]);
        $this->owner = User::factory()->create();
        $vendor = $this->owner->vendor()->create(['name_en' => 'Store', 'name_ar' => 'متجر', 'mobile' => '0501234567',
            'address' => 'Vendor street 5', 'latitude' => 24.7, 'longitude' => 46.6]);
        $this->product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Paper', 'sku' => 'SKU-R', 'category' => 'Paper',
            'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue', 'stock_quantity' => 0]);
        $item = $this->order->items()->create(['product_id' => $this->product->id, 'name' => 'Paper', 'price' => 1000, 'quantity' => 4]);
        $this->order->procurements()->create(['vendor_id' => $vendor->id, 'reason' => 'approved', 'closed_at' => now()]);
        $this->actingAs($this->owner)->post('/en/orders/'.$this->order->id.'/pickups', ['revision' => 0, 'quantities' => [$item->id => 4]])->assertRedirect();
        $pickup = PickupTask::sole();
        $pickup->update(['status' => 'delivered', 'delivered_at' => now()]);
        $pickup->procurement->update(['fulfillment_status' => 'delivered']);
        $warehouse = Warehouse::create(['name' => 'Main', 'code' => 'RUH1', 'address' => 'Warehouse road', 'contact_mobile' => '0110000000', 'active' => true]);
        $this->location = $warehouse->locations()->create(['name' => 'Aisle', 'code' => 'A-01', 'active' => true])->id;
        $this->actingAs($this->admin)->post('/en/inbound/receiving-notes/pickups/'.$pickup->id);
        $note = ReceivingNote::sole();
        $line = $note->lines()->sole();
        $this->put('/en/inbound/receiving-notes/'.$note->id, ['warehouse_id' => $warehouse->id, 'action' => 'complete', 'lines' => [$line->id => [
            'accepted' => 2, 'damaged' => 1, 'incorrect' => 1, 'missing' => 0, 'excess' => 0,
            'warehouse_location_id' => $this->location, 'notes' => 'Crushed corner, one wrong item']]])->assertRedirect();
        $this->assertSame(2, $this->product->fresh()->blocked_quantity);

        return $note->fresh('lines');
    }

    private function courier(string $email = 'courier@example.test'): User
    {
        $courier = User::factory()->create(['email' => $email]);
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $courier->assignRole(Role::where(['name' => 'Courier', 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
        setPermissionsTeamId(null);

        return $courier;
    }

    private function create(ReceivingNote $note, array $extra = []): VendorReturn
    {
        $line = $note->lines->sole();
        $this->actingAs($this->admin)->post('/en/inbound/vendor-returns', [
            'vendor_id' => $note->vendor_id, 'receiving_note_id' => $note->id, 'reason' => 'damaged_defective',
            'lines' => [['product_id' => $line->product_id, 'receiving_note_line_id' => $line->id, 'quantity' => 2]],
            'files' => [UploadedFile::fake()->image('damage.jpg')], ...$extra,
        ])->assertRedirect();

        return VendorReturn::latest('id')->firstOrFail();
    }

    public function test_return_is_created_from_a_receiving_note_with_required_evidence(): void
    {
        $note = $this->grn();
        $this->get('/en/inbound/receiving-notes/'.$note->id)->assertOk()->assertSee(__('returns.create_from_grn'));
        $this->get('/en/inbound/vendor-returns/create?note='.$note->id)->assertOk()->assertSee('SKU-R')->assertSee('value="2"', false);
        $line = $note->lines->sole();
        $base = ['vendor_id' => $note->vendor_id, 'receiving_note_id' => $note->id,
            'lines' => [['product_id' => $line->product_id, 'receiving_note_line_id' => $line->id, 'quantity' => 2]]];
        $this->post('/en/inbound/vendor-returns', [...$base, 'reason' => 'damaged_defective'])->assertSessionHasErrors('files');
        $this->post('/en/inbound/vendor-returns', [...$base, 'reason' => 'other'])->assertSessionHasErrors('reason_note');
        $this->post('/en/inbound/vendor-returns', [...$base, 'reason' => 'wrong_product',
            'lines' => [['product_id' => $line->product_id, 'receiving_note_line_id' => $line->id, 'quantity' => 3]]])->assertSessionHasErrors('lines.0.quantity');
        $this->post('/en/inbound/vendor-returns', [...$base, 'reason' => 'wrong_product', 'lines' => [['product_id' => $line->product_id, 'quantity' => 0]]])
            ->assertSessionHasErrors('lines');
        $this->assertDatabaseCount('vendor_returns', 0);

        $return = $this->create($note, ['inspection_notes' => 'Box crushed on arrival']);
        $this->assertSame('RTN-'.str_pad((string) $return->id, 6, '0', STR_PAD_LEFT), $return->number);
        $this->assertSame(['requested', $note->procurement_id, $note->pickup_task_id], [$return->status, $return->procurement_id, $return->pickup_task_id]);
        $this->assertSame(2, $return->lines()->sole()->quantity);
        $file = $return->files()->sole();
        Storage::disk('local')->assertExists($file->path);
        $this->get('/en/inbound/vendor-returns/'.$return->id)->assertOk()->assertSee('Box crushed on arrival')->assertSee(__('returns.send'))
            ->assertSee($note->number);
        $this->get('/en/inbound/vendor-returns/'.$return->id.'/files/'.$file->id)->assertOk();
        $this->get('/en/inbound/vendor-returns')->assertOk()->assertSee($return->number);
        $this->get('/en/inbound/reverse-pickup')->assertRedirect('/en/inbound/vendor-returns');

        // The units are already on a return: a second one cannot take them again.
        $this->post('/en/inbound/vendor-returns', [...$base, 'reason' => 'wrong_product'])->assertSessionHasErrors('lines.0.quantity');
    }

    public function test_full_flow_with_return_pickup_replacement_and_close(): void
    {
        $note = $this->grn();
        $return = $this->create($note, ['replacement_required' => 1]);
        $url = '/en/inbound/vendor-returns/'.$return->id;
        $this->post($url.'/pickup')->assertConflict();
        $this->post($url.'/send')->assertRedirect();
        $this->assertSame(1, $this->owner->notifications()->where('type', VendorReturnUpdate::class)->count());

        $this->actingAs($this->owner)->get('/en/vendor/returns')->assertOk()->assertSee($return->number);
        $this->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $return->fresh()->status);
        $this->assertSame(1, $this->admin->notifications()->where('type', VendorReturnUpdate::class)->count());

        $this->actingAs($this->admin)->post($url.'/pickup')->assertRedirect();
        $pickup = PickupTask::where('direction', 'return')->sole();
        $this->assertSame(['pickup_generated', $return->id, null], [$return->fresh()->status, $pickup->vendor_return_id, $pickup->procurement_id]);
        $this->assertSame('Vendor street 5', $pickup->destination['address']);
        $this->assertSame('Warehouse road', $pickup->origin['address']);
        $this->assertSame(2, $pickup->contents[0]['quantity']);

        $courier = $this->courier();
        $pickupUrl = '/en/pickups/'.$pickup->id;
        $this->get($pickupUrl)->assertOk()->assertSee(__('returns.pickup_return'));
        $this->get('/en/pickups')->assertOk()->assertSee($pickup->number);
        $this->patch($pickupUrl.'/assignment', ['assignee' => 'courier', 'courier_id' => $courier->id])->assertRedirect();
        $this->actingAs($courier)->get($pickupUrl)->assertOk()->assertSee(__('returns.destination'))->assertSee('Vendor street 5')->assertSee('0501234567');
        $this->post($pickupUrl.'/accept')->assertRedirect();
        $this->post($pickupUrl.'/picked-up', ['photo' => UploadedFile::fake()->image('load.jpg')])->assertRedirect();
        $this->assertSame('picked', $return->fresh()->status);
        $this->post($pickupUrl.'/delivered', ['photo' => UploadedFile::fake()->image('handover.jpg')])->assertRedirect();
        $this->assertSame('returned_to_vendor', $return->fresh()->status);
        $this->assertSame(0, $this->product->fresh()->blocked_quantity);
        $this->assertSame(2, $this->product->fresh()->warehouse_quantity);
        $move = StockMovement::where('type', 'return_to_vendor')->sole();
        $this->assertSame(['blocked', -2, $return->id], [$move->bucket, $move->quantity, $move->reference_id]);
        $this->assertSame('received', $note->procurement->fresh()->fulfillment_status, 'Return pickups do not reopen the procurement');

        $this->actingAs($this->admin)->post($url.'/close', ['disposition' => 'credit_note'])->assertConflict();
        $this->post($url.'/replacement', ['note' => 'Please send 2 new boxes'])->assertRedirect();
        $this->assertSame('replacement_pending', $return->fresh()->status);

        $this->actingAs($this->owner)->post('/en/vendor/returns/'.$return->id.'/replacement-ready', ['note' => 'Ready at gate B'])->assertRedirect();
        $replacement = PickupTask::where('direction', 'inbound')->where('vendor_return_id', $return->id)->sole();
        $this->assertSame($replacement->id, $return->fresh()->replacement_pickup_id);
        $this->post('/en/vendor/returns/'.$return->id.'/replacement-ready')->assertConflict();

        $this->actingAs($this->admin)->patch('/en/pickups/'.$replacement->id.'/assignment', ['assignee' => 'courier', 'courier_id' => $courier->id])->assertRedirect();
        $this->actingAs($courier)->post('/en/pickups/'.$replacement->id.'/accept');
        $this->post('/en/pickups/'.$replacement->id.'/picked-up', ['photo' => UploadedFile::fake()->image('a.jpg')]);
        $this->post('/en/pickups/'.$replacement->id.'/delivered', ['photo' => UploadedFile::fake()->image('b.jpg')])->assertRedirect();
        $this->assertSame('delivered', $replacement->fresh()->status);

        $this->actingAs($this->admin)->post('/en/inbound/receiving-notes/pickups/'.$replacement->id)->assertRedirect();
        $grn = ReceivingNote::where('pickup_task_id', $replacement->id)->sole();
        $this->assertSame($return->vendor_id, $grn->vendor_id);
        $this->put('/en/inbound/receiving-notes/'.$grn->id, ['warehouse_id' => Warehouse::where('code', 'RUH1')->value('id'), 'action' => 'complete', 'lines' => [$grn->lines()->sole()->id => [
            'accepted' => 2, 'damaged' => 0, 'incorrect' => 0, 'missing' => 0, 'excess' => 0, 'warehouse_location_id' => $this->location]]])->assertRedirect();
        $this->assertSame('replacement_received', $return->fresh()->status);
        $this->assertSame(4, $this->product->fresh()->warehouse_quantity);

        $this->post($url.'/close', ['disposition' => 'credit_note', 'return_cost' => '12.50', 'note' => 'Settled'])->assertRedirect();
        $return->refresh();
        $this->assertSame(['closed', 'credit_note', 1250], [$return->status, $return->disposition, $return->return_cost]);
        $this->assertNotNull($return->closed_at);
        $this->assertSame(['requested', 'pending_vendor_approval', 'approved', 'pickup_generated', 'picked', 'returned_to_vendor',
            'replacement_pending', 'replacement_pending', 'replacement_received', 'closed'], $return->events()->pluck('to_status')->all());
        $this->get($url)->assertOk()->assertSee(__('returns.status.closed'))->assertSee($pickup->number)->assertSee($replacement->number);
        $this->post($url.'/close', ['disposition' => 'write_off'])->assertConflict();
    }

    public function test_vendor_rejection_keeps_reason_and_history(): void
    {
        $note = $this->grn();
        $return = $this->create($note);
        $this->actingAs($this->owner)->get('/en/vendor/returns/'.$return->id)->assertNotFound();
        $this->actingAs($this->admin)->post('/en/inbound/vendor-returns/'.$return->id.'/send');
        $this->actingAs($this->owner)->get('/en/vendor/returns/'.$return->id)->assertOk()->assertSee(__('returns.vendor_reject'));
        $this->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'reject'])->assertSessionHasErrors('response');
        $this->post('/en/vendor/returns/'.$return->id.'/files', ['files' => [UploadedFile::fake()->image('ours.jpg')]])->assertRedirect();
        $this->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'reject', 'response' => 'Goods left us intact'])->assertRedirect();
        $return->refresh();
        $this->assertSame(['rejected', 'Goods left us intact', 'Goods left us intact'], [$return->status, $return->rejected_reason, $return->vendor_response]);
        $this->assertSame(['warehouse', 'vendor'], $return->files()->pluck('side')->all());
        $this->assertSame('rejected', $this->admin->notifications()->where('type', VendorReturnUpdate::class)->sole()->data['event']);
        $this->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'approve'])->assertConflict();

        $this->actingAs($this->admin)->get('/en/inbound/vendor-returns/'.$return->id)->assertOk()->assertSee('Goods left us intact')->assertSee(__('returns.rejected_banner'));
        $this->post('/en/inbound/vendor-returns/'.$return->id.'/close', ['disposition' => 'write_off'])->assertRedirect();
        $this->assertSame(['requested', 'pending_vendor_approval', 'rejected', 'closed'], $return->events()->pluck('to_status')->all());
        $this->assertSame(2, $this->product->fresh()->blocked_quantity, 'Nothing shipped, quarantine unchanged');
        $this->get('/en/notifications')->assertOk();
    }

    public function test_access_rules_and_vendor_order_status(): void
    {
        $note = $this->grn();
        $return = $this->create($note);
        $this->post('/en/inbound/vendor-returns/'.$return->id.'/send');
        $other = User::factory()->create();
        $other->vendor()->create(['name_en' => 'Other', 'name_ar' => 'آخر', 'mobile' => '0509999999']);
        $this->actingAs($other)->get('/en/vendor/returns/'.$return->id)->assertNotFound();
        $this->get('/en/vendor/returns')->assertOk()->assertDontSee($return->number);
        $this->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'approve'])->assertNotFound();
        $this->get('/en/inbound/vendor-returns')->assertForbidden();

        $courier = $this->courier();
        $this->actingAs($courier)->get('/en/inbound/vendor-returns')->assertForbidden();
        $this->get('/en/inbound/vendor-returns/'.$return->id)->assertForbidden();
        $this->get('/en/vendor/returns')->assertForbidden();

        $this->actingAs($this->owner)->post('/en/vendor/returns/'.$return->id.'/response', ['decision' => 'approve']);
        $this->actingAs($this->admin)->post('/en/inbound/vendor-returns/'.$return->id.'/pickup');
        $pickup = PickupTask::where('direction', 'return')->sole();
        $this->actingAs($courier)->get('/en/pickups/'.$pickup->id)->assertNotFound();
        $this->actingAs($this->owner)->get('/en/pickups/'.$pickup->id)->assertOk()->assertSee(__('returns.pickup_return'));
        $this->actingAs($other)->get('/en/pickups/'.$pickup->id)->assertNotFound();

        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $role = Role::create(['name' => 'Warehouse', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
        $role->syncPermissions(['admin.access', 'warehouse.receive']);
        $keeper = User::factory()->create();
        $keeper->assignRole($role);
        setPermissionsTeamId(null);
        $this->actingAs($keeper)->get('/en/inbound/vendor-returns/'.$return->id)->assertOk();

        // Part 0: the vendor sees warehouse progress instead of "processing".
        $this->actingAs($this->owner)->get('/en/orders/'.$this->order->id)->assertOk()->assertSee(__('vendors.warehouse_received'));
        $this->get('/en/orders?queue=history')->assertOk()->assertSee('RTN-ORDER');
    }
}
