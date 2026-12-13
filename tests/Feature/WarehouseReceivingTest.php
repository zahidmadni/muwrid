<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\PickupTask;
use App\Models\Product;
use App\Models\ReceivingNote;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ReceivingDiscrepancy;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WarehouseReceivingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private int $location;

    /** @return array{PickupTask, User, User} pickup (delivered), admin, vendor owner */
    private function delivered(string $status = 'delivered'): array
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $order = Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'GRN-ORDER',
            'status' => 'processing', 'department' => 'Ops', 'delivery_address' => 'Buyer', 'subtotal' => 4000, 'tax' => 0, 'total' => 4000]);
        $owner = User::factory()->create();
        $vendor = $owner->vendor()->create(['name_en' => 'Store', 'name_ar' => 'متجر', 'mobile' => '0501234567', 'address' => 'Street']);
        $this->product = Product::create(['vendor_id' => $vendor->id, 'name' => 'Paper', 'sku' => 'SKU-G', 'barcode' => '6281000000017',
            'category' => 'Paper', 'unit' => 'box', 'price' => 1000, 'description' => 'Paper', 'illustration' => 'box', 'color' => 'blue', 'stock_quantity' => 10]);
        $item = $order->items()->create(['product_id' => $this->product->id, 'name' => 'Paper', 'price' => 1000, 'quantity' => 4]);
        $order->procurements()->create(['vendor_id' => $vendor->id, 'reason' => 'approved', 'closed_at' => now()]);
        $this->actingAs($owner)->post('/en/orders/'.$order->id.'/pickups', ['revision' => 0, 'quantities' => [$item->id => 4]])->assertRedirect();
        $pickup = PickupTask::sole();
        $pickup->update(['status' => $status, 'delivered_at' => now()]);
        $pickup->procurement->update(['fulfillment_status' => 'delivered']);
        $warehouse = Warehouse::create(['name' => 'Main', 'code' => 'RUH1', 'active' => true]);
        $this->location = $warehouse->locations()->create(['name' => 'Aisle A', 'code' => 'A-01', 'active' => true])->id;

        return [$pickup, $admin, $owner];
    }

    private function staff(array $permissions, string $name): User
    {
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $role = Role::create(['name' => $name, 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
        $role->syncPermissions(['admin.access', ...$permissions]);
        $user = User::factory()->create();
        $user->assignRole($role);
        setPermissionsTeamId(null);

        return $user;
    }

    private function line(ReceivingNote $note, array $counts): array
    {
        $line = $note->lines()->sole();

        return ['warehouse_id' => $note->warehouse_id ?? Warehouse::where('code', 'RUH1')->value('id'), 'lines' => [$line->id => [
            'accepted' => 0, 'damaged' => 0, 'incorrect' => 0, 'missing' => 0, 'excess' => 0, ...$counts,
        ]]];
    }

    public function test_grn_is_created_once_from_a_delivered_pickup(): void
    {
        [$pickup, $admin] = $this->delivered();
        $this->actingAs($admin)->get('/en/pickups/'.$pickup->id)->assertOk()->assertSee(__('receiving.receive'));
        $this->post('/en/inbound/receiving-notes/pickups/'.$pickup->id)->assertRedirect();
        $note = ReceivingNote::sole();
        $this->post('/en/inbound/receiving-notes/pickups/'.$pickup->id)->assertRedirect('/en/inbound/receiving-notes/'.$note->id);
        $this->assertDatabaseCount('receiving_notes', 1);
        $this->assertSame('GRN-'.str_pad((string) $note->id, 6, '0', STR_PAD_LEFT), $note->number);
        $this->assertSame('draft', $note->status);
        $this->assertSame($pickup->procurement->vendor_id, $note->vendor_id);
        $line = $note->lines()->sole();
        $this->assertSame([4, 4, $this->product->id], [$line->expected, $line->accepted, $line->product_id]);
        $this->assertSame(Warehouse::sole()->id, $note->warehouse_id);

        $this->get('/en/inbound/receiving-notes/'.$note->id)->assertOk()->assertSee('data-grn-scan', false)
            ->assertSee('6281000000017')->assertSee('js/receiving.js');
        $this->get('/en/inbound/receiving-notes')->assertOk()->assertSee($note->number)->assertSee(__('receiving.status.draft'));
        $this->get('/en/inbound/receiving-notes?status=completed')->assertOk()->assertDontSee($note->number);
        $this->get('/en/pickups/'.$pickup->id)->assertOk()->assertSee(__('receiving.continue'));
    }

    public function test_undelivered_pickups_cannot_be_received(): void
    {
        [$pickup, $admin] = $this->delivered('picked_up');
        $this->actingAs($admin)->post('/en/inbound/receiving-notes/pickups/'.$pickup->id)->assertConflict();
        $this->assertDatabaseCount('receiving_notes', 0);
    }

    public function test_completion_rules_stock_movements_notification_and_double_complete(): void
    {
        [$pickup, $admin] = $this->delivered();
        $this->actingAs($admin)->post('/en/inbound/receiving-notes/pickups/'.$pickup->id);
        $note = ReceivingNote::sole();
        $url = '/en/inbound/receiving-notes/'.$note->id;
        $id = $note->lines()->sole()->id;

        // Drafts may be saved incomplete; completion enforces the rules.
        $this->put($url, [...$this->line($note, ['accepted' => 1]), 'action' => 'draft'])->assertRedirect($url);
        $this->assertSame(1, $note->lines()->sole()->accepted);
        $this->put($url, [...$this->line($note, ['accepted' => 1]), 'action' => 'complete'])
            ->assertSessionHasErrors(["lines.$id.accepted", "lines.$id.warehouse_location_id"]);
        $this->put($url, [...$this->line($note, ['accepted' => 2, 'damaged' => 1, 'missing' => 1]), 'action' => 'complete'])
            ->assertSessionHasErrors(["lines.$id.notes", "lines.$id.warehouse_location_id"]);
        $this->assertSame('draft', $note->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);

        $data = $this->line($note, ['accepted' => 2, 'damaged' => 1, 'missing' => 1, 'excess' => 3,
            'warehouse_location_id' => $this->location, 'notes' => 'One box crushed, one short']);
        $data['photos'] = [$id => UploadedFile::fake()->image('crushed.jpg')];
        $this->put($url, [...$data, 'action' => 'complete'])->assertRedirect($url);

        $note->refresh();
        $this->assertSame('completed', $note->status);
        $this->assertNotNull($note->completed_at);
        $this->product->refresh();
        $this->assertSame([2, 10], [$this->product->warehouse_quantity, $this->product->stock_quantity], 'Excess is not stocked unless ticked; vendor stock untouched');
        $this->assertSame(1, $this->product->blocked_quantity);
        $movements = StockMovement::orderBy('id')->get();
        $this->assertSame([['saleable', 2, 'receipt', $this->location], ['blocked', 1, 'quarantine', $this->location]],
            $movements->map(fn ($m) => [$m->bucket, $m->quantity, $m->type, $m->warehouse_location_id])->all());
        $this->assertTrue($movements->every(fn ($m) => $m->reference_id === $note->id && $m->reference_type === $note->getMorphClass()));
        Storage::disk('local')->assertExists($note->lines()->sole()->photo_path);

        $notice = $admin->notifications()->where('type', ReceivingDiscrepancy::class)->sole();
        $this->assertSame([1, 1, 3], [$notice->data['damaged'], $notice->data['missing'], $notice->data['excess']]);
        $this->assertDatabaseHas('admin_actions', ['action' => 'receiving.completed', 'subject_id' => $note->id]);

        $task = $pickup->procurement->fresh();
        $this->assertSame('received', $task->fulfillment_status);
        $this->assertSame(['received' => 4, 'correct' => 3, 'rejected' => 1], array_intersect_key($task->performance_review, array_flip(['received', 'correct', 'rejected'])));

        $this->put($url, [...$data, 'action' => 'complete'])->assertConflict();
        $this->assertSame(2, $this->product->fresh()->warehouse_quantity);
        $this->get($url)->assertOk()->assertSee(__('receiving.print'))->assertDontSee('data-grn-scan', false)->assertSee('One box crushed');
        $this->get($url.'/lines/'.$id.'/photo')->assertOk();
        $this->get('/en/inbound/receiving-notes')->assertOk()->assertSee(__('receiving.discrepancy'));
        $this->get(route('admin.inventory.stock-movement'))->assertOk()->assertSee('SKU-G')->assertSee($note->number)->assertSee('+2');
        $this->get(route('admin.inventory.index'))->assertOk()->assertSee(__('receiving.blocked_quantity'));
        $this->get('/en/notifications')->assertOk()->assertSee(__('receiving.notify_title', ['number' => $note->number, 'pickup' => $pickup->number]));
    }

    public function test_clean_receipt_with_accepted_excess_sends_no_discrepancy_for_exact_counts(): void
    {
        [$pickup, $admin] = $this->delivered();
        $this->actingAs($admin)->post('/en/inbound/receiving-notes/pickups/'.$pickup->id);
        $note = ReceivingNote::sole();
        $url = '/en/inbound/receiving-notes/'.$note->id;
        $this->put($url, [...$this->line($note, ['accepted' => 4, 'warehouse_location_id' => $this->location]), 'action' => 'complete'])->assertRedirect($url);
        $this->assertSame(4, $this->product->fresh()->warehouse_quantity);
        $this->assertSame(4, (int) \App\Models\StockReservation::where('product_id', $this->product->id)->where('status', 'reserved')->sum('quantity'),
            'Received vendor units are held for the order so it can be picked');
        $this->assertTrue(app(\App\Services\OutboundFulfilment::class)->ready(Order::sole()));
        $this->assertSame(0, $admin->notifications()->where('type', ReceivingDiscrepancy::class)->count());

        $other = Warehouse::create(['name' => 'Other', 'code' => 'JED1', 'active' => true]);
        $foreign = $other->locations()->create(['name' => 'B', 'code' => 'B-01', 'active' => true])->id;
        $pickup2 = $pickup->replicate(['number', 'revision'])->fill(['number' => 'PU-X', 'revision' => 1]);
        $pickup2->save();
        $this->post('/en/inbound/receiving-notes/pickups/'.$pickup2->id);
        $second = ReceivingNote::latest('id')->first();
        $url2 = '/en/inbound/receiving-notes/'.$second->id;
        $this->put($url2, [...$this->line($second, ['accepted' => 4, 'excess' => 2, 'accept_excess' => 1, 'warehouse_location_id' => $foreign]),
            'warehouse_id' => Warehouse::where('code', 'RUH1')->value('id'), 'action' => 'complete'])->assertSessionHasErrors("lines.{$second->lines()->sole()->id}.warehouse_location_id");
        $this->put($url2, [...$this->line($second, ['accepted' => 4, 'excess' => 2, 'accept_excess' => 1, 'warehouse_location_id' => $this->location]),
            'warehouse_id' => Warehouse::where('code', 'RUH1')->value('id'), 'action' => 'complete'])->assertRedirect($url2);
        $this->assertSame(10, $this->product->fresh()->warehouse_quantity);
        $this->assertSame(4, (int) \App\Models\StockReservation::where('product_id', $this->product->id)->where('status', 'reserved')->sum('quantity'), 'Never more than the line');
        $this->assertSame(1, $admin->notifications()->where('type', ReceivingDiscrepancy::class)->count());
    }

    public function test_couriers_vendors_and_other_staff_are_forbidden_but_warehouse_staff_can_receive(): void
    {
        [$pickup, $admin, $owner] = $this->delivered();
        $this->actingAs($admin)->post('/en/inbound/receiving-notes/pickups/'.$pickup->id);
        $note = ReceivingNote::sole();
        $courier = $this->staff(['pickups.collect'], 'Driver');
        $catalog = $this->staff(['catalog.products.view'], 'Catalog');
        foreach ([$courier, $owner, $catalog] as $user) {
            $this->actingAs($user)->get('/en/inbound/receiving-notes')->assertForbidden();
            $this->get('/en/inbound/receiving-notes/'.$note->id)->assertForbidden();
            $this->post('/en/inbound/receiving-notes/pickups/'.$pickup->id)->assertForbidden();
            $this->put('/en/inbound/receiving-notes/'.$note->id, [...$this->line($note, ['accepted' => 4, 'warehouse_location_id' => $this->location]), 'action' => 'complete'])->assertForbidden();
        }
        $this->assertSame('draft', $note->fresh()->status);

        $keeper = $this->staff(['warehouse.receive'], 'Warehouse staff');
        $this->actingAs($keeper)->get('/en/dashboard')->assertRedirect('/en/inbound/receiving-notes');
        $this->get('/en/inbound/receiving-notes')->assertOk()->assertSee($note->number)
            ->assertDontSee(route('admin.inbound.put-away-batches'), false);
        $this->get('/en/inbound/put-away-batches')->assertForbidden();
        $this->get('/en/pickups/'.$pickup->id)->assertForbidden();
        $this->put('/en/inbound/receiving-notes/'.$note->id, [...$this->line($note, ['accepted' => 4, 'warehouse_location_id' => $this->location]), 'action' => 'complete'])->assertRedirect();
        $this->assertSame('completed', $note->fresh()->status);
        $this->assertSame($keeper->id, $note->fresh()->received_by);
    }
}
