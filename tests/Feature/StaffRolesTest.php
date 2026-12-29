<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $user->assignRole(Role::where(['name' => $role, 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail());
        setPermissionsTeamId(null);

        return $user;
    }

    public function test_seeded_operations_roles_have_only_their_permissions_and_a_home_page(): void
    {
        foreach (PlatformAccess::STAFF_ROLES as $name => [, $permissions]) {
            $role = Role::where(['name' => $name, 'company_id' => PlatformAccess::TEAM_ID])->firstOrFail();
            $this->assertEqualsCanonicalizing(['admin.access', ...$permissions], $role->permissions->pluck('name')->all(), $name);
        }
        $homes = [
            'Product Admin' => '/en/products', 'Procurement Admin' => '/en/order-fulfillment', 'Pickup Admin' => '/en/pickups',
            'Warehouse Manager' => '/en/inbound/receiving-notes', 'Warehouse Staff' => '/en/inbound/receiving-notes',
            'Delivery Admin' => '/en/order-fulfillment', 'Finance' => '/en/order-fulfillment', 'Customer Service' => '/en/order-fulfillment',
        ];
        foreach ($homes as $role => $home) {
            $user = $this->staff($role);
            $this->assertFalse($user->isCourier(), $role);
            $this->assertSame('dashboard', $user->workspaceRouteName(), $role);
            $this->actingAs($user)->get('/en/dashboard')->assertRedirect($home);
            $this->get($home)->assertOk();
        }
    }

    public function test_order_roles_are_limited_to_their_actions(): void
    {
        $company = Company::create(['name' => 'Buyer', 'trial_ends_at' => now()->addWeek()]);
        $buyer = User::factory()->create(['company_id' => $company->id]);
        $make = fn (string $status) => Order::create(['company_id' => $company->id, 'user_id' => $buyer->id, 'number' => 'R-'.$status,
            'status' => $status, 'department' => 'Ops', 'delivery_address' => 'Buyer', 'subtotal' => 1000, 'tax' => 0, 'total' => 1000]);
        $pending = $make('pending');
        $processing = $make('processing');

        $finance = $this->staff('Finance');
        $this->actingAs($finance)->get('/en/order-fulfillment/'.$processing->id)->assertOk()->assertDontSee(__('procurement-actions.sourcing'));
        $this->getJson('/en/order-fulfillment/'.$processing->id)->assertOk()->assertJsonPath('next_statuses', []);
        $this->patchJson('/en/order-fulfillment/'.$processing->id, ['status' => 'shipped'])->assertForbidden();
        $this->get('/en/procurement-reminders')->assertForbidden();
        $this->get('/en/pickups')->assertForbidden();

        $delivery = $this->staff('Delivery Admin');
        $this->actingAs($delivery)->getJson('/en/order-fulfillment/'.$pending->id)->assertJsonPath('next_statuses', []);
        $this->patchJson('/en/order-fulfillment/'.$pending->id, ['status' => 'approved'])->assertForbidden();
        $this->patchJson('/en/order-fulfillment/'.$processing->id, ['status' => 'shipped'])->assertNoContent();
        $this->assertSame('shipped', $processing->fresh()->status);
        $this->patchJson('/en/order-fulfillment/'.$processing->id, ['status' => 'delivered'])->assertNoContent();

        $pickups = $this->staff('Pickup Admin');
        $this->actingAs($pickups)->get('/en/orders')->assertForbidden();
        $this->get('/en/inbound/receiving-notes')->assertForbidden();

        $warehouse = $this->staff('Warehouse Staff');
        $this->actingAs($warehouse)->get('/en/inventory')->assertForbidden();
        $this->get('/en/orders')->assertForbidden();
        $this->actingAs($this->staff('Warehouse Manager'))->get('/en/inventory')->assertOk();
    }
}
