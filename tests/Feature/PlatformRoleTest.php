<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Database\Seeders\PlatformRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlatformRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_delegated_platform_access_is_scoped_revocable_and_audited(): void
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $staff = User::factory()->create();
        $buyer = app(WorkspaceService::class)->create([
            'name' => 'Buyer', 'company' => 'Example', 'email' => 'buyer@example.test', 'password' => 'Passphrase123',
        ]);

        $this->actingAs($admin)->get(route('admin.platform-roles.create'))->assertOk()->assertSee('Role description');
        $this->post(route('admin.platform-roles.store'), [
            'name' => 'Editor', 'description' => 'Maintains website content', 'permissions' => ['homepage.manage'],
        ])->assertRedirect(route('admin.platform-roles.index'));
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', 'Editor')->firstOrFail();

        $this->get(route('admin.users.index'))->assertOk()
            ->assertSee($admin->email)->assertDontSee($staff->email)->assertDontSee($buyer->email);
        // The buyer directory page loads its rows as JSON.
        $this->get(route('admin.buyers.index'))->assertOk();
        $this->getJson(route('admin.buyers.index'))->assertOk()
            ->assertSee($buyer->email)->assertDontSee($staff->email)->assertDontSee($admin->email);
        $buyerSummary = route('admin.buyers.show', $buyer);
        $this->get(route('admin.users.edit', $buyer))->assertRedirect($buyerSummary);
        $this->get($buyerSummary)->assertOk()->assertSee('Buyer summary')
            ->assertSee('<div class="buyer-360-breadcrumb">', false)
            ->assertSee('href="'.route('admin.buyers.index').'" class="admin-subnav-link active" aria-current="page"', false)
            ->assertDontSee('href="'.route('admin.users.index').'" class="admin-subnav-link active"', false)
            ->assertDontSee(route('admin.platform-roles.assign', $role));
        $this->put(route('admin.platform-roles.assign', $role), [
            'email' => $buyer->email, 'assigned' => true,
        ])->assertSessionHasErrors('email');
        $this->assertFalse($buyer->platformRoles()->exists());

        $this->get(route('admin.platform-roles.index', ['q' => 'Maintains']))->assertOk()
            ->assertSee('Maintains website content');
        $this->get(route('admin.platform-roles.edit', $role))->assertOk()
            ->assertSee('Maintains website content');
        $editUser = route('admin.users.edit', $staff);
        $this->get($editUser)->assertOk()->assertSee('No platform roles assigned.')
            ->assertSee(route('admin.platform-roles.assign', $role));

        $this->put(route('admin.platform-roles.assign', $role), [
            'email' => $staff->email, 'assigned' => true, 'return_to_user' => true,
        ])->assertRedirect($editUser);
        $this->get($editUser)->assertOk()->assertSee('Revoke role');
        $this->get(route('admin.users.index'))->assertOk()->assertSee($staff->email)->assertSee('Editor');
        $this->get(route('admin.platform-roles.index', ['q' => 'Editor']))
            ->assertOk()->assertSee('Editor')->assertSee('Role assigned')->assertSee($admin->name);
        $this->assertDatabaseHas('admin_actions', ['actor_id' => $admin->id, 'action' => 'platform_role.assigned', 'subject_id' => $role->id]);
        $this->assertDatabaseHas('model_has_roles', ['model_id' => $staff->id, 'company_id' => PlatformAccess::TEAM_ID]);

        $this->actingAs($staff)->get(route('dashboard'))->assertRedirect(route('admin.homepage.index', ['section' => 'business']));
        $settings = route('admin.account-settings');
        $this->get($settings)->assertOk()->assertSee('Editor')->assertDontSee('dashboard.platform_access');
        $this->from($settings)->patch(route('admin.account-settings.update'), [
            'name' => 'Updated editor', 'email' => 'changed@example.test', 'is_active' => false,
        ])->assertRedirect($settings);
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Updated editor', 'email' => $staff->email, 'is_active' => true]);

        $this->get(route('admin.homepage.index', ['section' => 'business']))->assertOk()->assertDontSee(route('admin.products.index'));
        $this->get(route('admin.products.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->put(route('admin.platform-roles.assign', $role), ['email' => $admin->email, 'assigned' => false])->assertForbidden();
        $this->get(route('workspace.overview'))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.platform-roles.update', $role), [
            'name' => 'Catalog editor', 'permissions' => \App\Services\PlatformAccess::PRODUCTS,
        ])->assertRedirect();
        $this->actingAs($staff)->get(route('admin.homepage.index', ['section' => 'business']))->assertForbidden();
        $this->get(route('admin.products.index'))->assertOk();

        $this->actingAs($admin)->put(route('admin.platform-roles.assign', $role), [
            'email' => $staff->email, 'assigned' => false,
        ])->assertRedirect();
        $this->actingAs($staff)->get(route('admin.products.index'))->assertForbidden();
        $this->assertDatabaseHas('admin_actions', ['actor_id' => $admin->id, 'action' => 'platform_role.revoked']);
    }

    public function test_role_management_rejects_critical_permissions_and_protected_roles(): void
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', PlatformAccess::ROLE)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.platform-roles.store'), [
            'name' => 'Elevated role', 'permissions' => ['permissions.manage', 'admin.users'],
        ])->assertSessionHasErrors(['permissions.0', 'permissions.1']);

        $this->put(route('admin.platform-roles.update', $role), [
            'name' => 'Renamed', 'permissions' => ['homepage.manage'],
        ])->assertForbidden();
        $this->put(route('admin.platform-roles.assign', $role), [
            'email' => $admin->email, 'assigned' => false,
        ])->assertForbidden();

        $this->get(route('workspace.overview'))->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => PlatformAccess::ROLE]);
    }

    public function test_default_role_seeder_preserves_customized_permissions(): void
    {
        $this->seed(PlatformRoleSeeder::class);
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', 'Content Manager')->firstOrFail();
        $role->syncPermissions(['admin.access', 'inquiries.manage']);

        $this->seed(PlatformRoleSeeder::class);

        $this->assertSame(['admin.access', 'inquiries.manage'], $role->fresh()->permissions->pluck('name')->sort()->values()->all());
        // Courier (migration), Content Manager and Product Manager, plus the operations staff sets.
        $this->assertSame(3 + count(PlatformAccess::STAFF_ROLES), Role::where('company_id', PlatformAccess::TEAM_ID)->count());
    }
}
