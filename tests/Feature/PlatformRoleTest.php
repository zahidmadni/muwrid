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
        $staff = app(WorkspaceService::class)->create([
            'name' => 'Site editor', 'company' => 'Example', 'email' => 'editor@example.test', 'password' => 'Passphrase123',
        ]);

        $this->actingAs($admin)->post(route('admin.platform-roles.store'), [
            'name' => 'Editor', 'permissions' => ['homepage.manage'],
        ])->assertRedirect(route('admin.platform-roles.index'));
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', 'Editor')->firstOrFail();

        $this->put(route('admin.platform-roles.assign', $role), [
            'email' => $staff->email, 'assigned' => true,
        ])->assertRedirect();
        $this->get(route('admin.platform-roles.index', ['q' => 'Editor']))
            ->assertOk()->assertSee('Editor')->assertSee('Role assigned')->assertSee($admin->name);
        $this->assertDatabaseHas('admin_actions', ['actor_id' => $admin->id, 'action' => 'platform_role.assigned', 'subject_id' => $role->id]);
        $this->assertDatabaseHas('model_has_roles', ['model_id' => $staff->id, 'company_id' => $staff->company_id]);

        $this->actingAs($staff)->get(route('dashboard'))->assertRedirect(route('admin.homepage.index'));
        $this->get(route('admin.homepage.index'))->assertOk()->assertDontSee(route('admin.products.index'));
        $this->get(route('admin.products.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->put(route('admin.platform-roles.assign', $role), ['email' => $admin->email, 'assigned' => false])->assertForbidden();
        $this->get(route('workspace.overview'))->assertOk()->assertViewIs('dashboard.index');

        $this->actingAs($admin)->put(route('admin.platform-roles.update', $role), [
            'name' => 'Catalog editor', 'permissions' => ['admin.products'],
        ])->assertRedirect();
        $this->actingAs($staff)->get(route('admin.homepage.index'))->assertForbidden();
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
        $this->assertSame(2, Role::where('company_id', PlatformAccess::TEAM_ID)->count());
    }
}
