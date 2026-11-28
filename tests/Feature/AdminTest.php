<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Order;
use App\Models\PricingAddOn;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        setPermissionsTeamId(null);
    }

    private function owner(string $email = 'owner@example.test'): User
    {
        $owner = app(WorkspaceService::class)->create(['name' => 'Company Owner', 'company' => 'Company '.$email, 'email' => $email, 'password' => 'SecurePass123']);
        setPermissionsTeamId(null);

        return $owner;
    }

    private function admin(): User
    {
        $user = User::create(['name' => 'Platform Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function order(User $user): Order
    {
        return $user->company->orders()->create(['user_id' => $user->id, 'number' => 'TEST-'.uniqid(), 'status' => 'pending', 'department' => 'Operations', 'delivery_address' => 'Riyadh', 'subtotal' => 10000, 'tax' => 1500, 'total' => 11500]);
    }

    private function productData(array $overrides = []): array
    {
        return array_replace(['name' => 'Admin Product', 'category' => 'Office supplies', 'sku' => 'ADMIN-001', 'description' => 'A useful product for every company.', 'price' => '12.35', 'unit' => 'Box of 12', 'illustration' => 'paper', 'color' => '#EDF2EA', 'active' => '1'], $overrides);
    }

    private function roleFor(User $user, string $name): Role
    {
        return Role::where('company_id', $user->company_id)->where('name', $name)->firstOrFail();
    }

    public function test_platform_admin_can_publish_edit_disable_and_delete_public_pricing_plans(): void
    {
        $index = '/en/pricing-editor';
        $url = $index.'/plans';
        $this->actingAs($this->owner())->get($index)->assertForbidden();
        $this->actingAs($this->admin())->get($index)->assertOk()->assertSee('Add plan');
        $this->get($url.'/create')->assertOk()->assertSee('Comparison table');

        $data = [
            'code' => 'team-pro', 'name_en' => 'Team Pro', 'name_ar' => 'فريق برو',
            'audience_en' => 'Distributed teams', 'audience_ar' => 'الفرق الموزعة',
            'action_en' => 'Choose Team Pro', 'action_ar' => 'اختر فريق برو',
            'price' => 4321, 'price_from' => 0, 'featured' => 0, 'published' => 1, 'position' => 25,
            'user_limit' => 24, 'inventory_limit' => 6,
            'features_en' => "Shared reporting\nPriority support", 'features_ar' => "تقارير مشتركة\nدعم ذو أولوية",
            'comparison' => collect(config('pricing.comparison'))->except(['users', 'locations'])->map(fn () => 'Yes')->all(),
        ];

        $this->post($url, array_replace($data, ['features_ar' => 'تقارير مشتركة']))
            ->assertSessionHasErrors('features_ar');
        $this->post($url, $data)->assertRedirect($index);
        $plan = PricingPlan::where('code', 'team-pro')->firstOrFail();

        $this->get('/en/pricing')->assertOk()->assertSee('Team Pro')->assertSee('4,321')->assertSee('Shared reporting');
        $this->get('/en')->assertOk()->assertSee('4,321');
        $this->get('/ar/pricing')->assertOk()->assertSee('فريق برو');
        $this->get('/en/contact?package=team-pro')->assertOk()->assertSee('I am interested in the Team Pro package.');
        $this->get($url.'/'.$plan->id.'/edit')->assertOk()->assertSee('Team Pro');
        $this->put($url.'/'.$plan->id, array_replace($data, ['price' => 4567]))->assertRedirect($index);
        $this->get('/en/pricing')->assertOk()->assertSee('4,567')->assertDontSee('4,321');

        $this->put($url.'/'.$plan->id, array_replace($data, ['published' => 0]))->assertRedirect($index);
        $this->get('/en/pricing')->assertOk()->assertDontSee('Team Pro');
        $this->get('/en/contact?package=team-pro')->assertOk()->assertDontSee('I am interested in the Team Pro package.');
        $this->assertDatabaseHas('pricing_plans', ['id' => $plan->id, 'published' => false]);
        $this->put($url.'/'.$plan->id, $data)->assertRedirect($index);
        $this->get('/en/pricing')->assertOk()->assertSee('Team Pro');
        $this->delete($url.'/'.$plan->id)->assertRedirect($index);
        $this->assertDatabaseMissing('pricing_plans', ['id' => $plan->id]);
        $this->assertDatabaseHas('admin_actions', ['action' => 'pricing.plan.deleted', 'subject_id' => $plan->id]);
    }

    public function test_platform_admin_can_manage_public_pricing_add_ons(): void
    {
        $index = '/en/pricing-editor';
        $url = $index.'/add-ons';
        $this->actingAs($this->admin())->get($url.'/create')->assertOk()->assertSee('Add add-on');
        $data = [
            'group_id' => 0, 'name_en' => 'Additional Warehouse Access', 'name_ar' => 'وصول إضافي للمستودع',
            'price_type' => 'annual', 'price' => 765, 'published' => 1, 'position' => 12,
        ];
        $this->post($url, $data)->assertRedirect($index);
        $entry = PricingAddOn::where('name_en', $data['name_en'])->firstOrFail();
        $this->get('/en/pricing')->assertOk()->assertSee($data['name_en'])->assertSee('765');
        $this->put($url.'/'.$entry->id, array_replace($data, ['price_type' => 'quote']))->assertRedirect($index);
        $this->assertDatabaseHas('pricing_add_ons', ['id' => $entry->id, 'price_type' => 'quote', 'price' => null]);
        $this->put($url.'/'.$entry->id, array_replace($data, ['published' => 0]))->assertRedirect($index);
        $this->get('/en/pricing')->assertOk()->assertDontSee($data['name_en']);
        $this->delete($url.'/'.$entry->id)->assertRedirect($index);
        $this->assertDatabaseMissing('pricing_add_ons', ['id' => $entry->id]);
    }

    public function test_company_owner_cannot_access_or_mutate_platform_administration(): void
    {
        $owner = $this->owner();
        $this->seed();
        $product = Product::first();
        $order = $this->order($owner);
        $this->actingAs($owner);
        foreach (['/en/users', '/en/users/create', '/en/products', '/en/products/create', '/en/access-roles', '/en/access-roles/create', '/en/order-fulfillment', '/en/subscriptions', '/en/users/'.$owner->id.'/edit', '/en/order-fulfillment/'.$order->id] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/en/products', $this->productData())->assertForbidden();
        $this->patch('/en/users/'.$owner->id, ['is_active' => false])->assertForbidden();
        $this->patch('/en/subscriptions/'.$owner->company_id, [])->assertForbidden();
        $this->patch('/en/order-fulfillment/'.$order->id, ['status' => 'approved'])->assertForbidden();
        $this->delete('/en/products/'.$product->id)->assertForbidden();
    }

    public function test_customer_role_named_admin_does_not_grant_platform_access(): void
    {
        $owner = $this->owner();
        setPermissionsTeamId($owner->company_id);
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web', 'company_id' => $owner->company_id]);
        $owner->assignRole($role);
        $this->assertFalse($owner->isPlatformAdmin());
        setPermissionsTeamId(null);
        $this->actingAs($owner)->get('/en/dashboard')->assertOk()->assertViewIs('dashboard.index');
    }

    public function test_standalone_admin_can_visit_every_page_without_a_company_or_subscription(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->seed();
        $product = Product::first();
        $order = $this->order($owner);
        $role = $this->roleFor($owner, 'Buyer');
        $this->assertNull($admin->company_id);
        foreach (['/en/dashboard', '/en/users', '/en/users/create', '/en/users/'.$admin->id.'/edit', '/en/users/'.$owner->id.'/edit', '/en/products', '/en/products/create', '/en/products/'.$product->id.'/edit', '/en/access-roles', '/en/access-roles/create', '/en/access-roles/'.$role->id.'/edit', '/en/order-fulfillment', '/en/order-fulfillment/'.$order->id, '/en/subscriptions', '/en/subscriptions/'.$owner->company_id.'/edit'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->assertNull(getPermissionsTeamId());
        }
        $this->post('/logout')->assertRedirect('/en');
        $this->assertGuest();
    }

    public function test_admin_login_and_authenticated_guest_redirect_to_admin_dashboard(): void
    {
        $admin = $this->admin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'SecurePass123'])->assertRedirect('/en/dashboard');
        $this->get('/en/login')->assertRedirect('/en/dashboard');
        $this->get('/en/dashboard')->assertOk()->assertViewIs('admin.dashboard');
        $this->get('/en')->assertOk();
    }

    public function test_admin_access_survives_own_workspace_trial_expiry_and_preserves_owner_role(): void
    {
        $owner = $this->owner();
        setPermissionsTeamId($owner->company_id);
        app(PlatformAccess::class)->grant($owner);
        $this->assertSame($owner->company_id, getPermissionsTeamId());
        $this->assertTrue($owner->hasRole('Owner'));
        $this->assertTrue($owner->isPlatformAdmin());
        setPermissionsTeamId(null);
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $this->actingAs($owner)->get('/en/dashboard')->assertOk();
        $this->get('/en/workspace-overview')->assertRedirect('/subscription');
    }

    public function test_admin_creates_updates_and_hides_products_from_customer_catalog(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->actingAs($admin)->post('/en/products', $this->productData())->assertRedirect('/en/products');
        $product = Product::where('sku', 'ADMIN-001')->firstOrFail();
        $this->assertSame(1235, $product->price);
        $this->actingAs($owner)->get('/marketplace')->assertSee('Admin Product');
        $this->actingAs($admin)->put('/en/products/'.$product->id, $this->productData(['name' => 'Hidden Product', 'active' => '0', 'price' => '23.99']))->assertSessionHas('success');
        $this->assertSame(2399, $product->fresh()->price);
        $this->actingAs($owner)->get('/marketplace')->assertDontSee('Hidden Product');
        $this->post('/cart/'.$product->id, ['quantity' => 1])->assertNotFound();
        $this->assertDatabaseHas('admin_actions', ['action' => 'product.updated', 'subject_id' => $product->id]);
    }

    public function test_product_photo_validation_and_deletion_preserve_order_history(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/en/products', $this->productData(['image' => UploadedFile::fake()->image('photo.png')]))->assertSessionHas('success');
        $product = Product::firstOrFail();
        Storage::disk('public')->assertExists($product->image_path);
        $path = $product->image_path;
        $this->delete('/en/products/'.$product->id)->assertSessionHas('success');
        Storage::disk('public')->assertMissing($path);
        $this->post('/en/products', $this->productData(['image' => UploadedFile::fake()->create('bad.svg', 10, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->post('/en/products', $this->productData(['price' => '1.234']))->assertSessionHasErrors('price');
        $this->seed();
        $product = Product::first();
        $owner = $this->owner();
        $order = $this->order($owner);
        $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'quantity' => 1, 'price' => $product->price]);
        $this->delete('/en/products/'.$product->id)->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_can_create_user_in_company_and_create_new_company_owner(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $buyer = $this->roleFor($owner, 'Buyer');
        $this->actingAs($admin)->post('/en/users', ['name' => 'New Buyer', 'email' => 'buyer@example.test', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'company_id' => $owner->company_id, 'role' => $buyer->id])->assertSessionHas('success');
        $user = User::where('email', 'buyer@example.test')->firstOrFail();
        $this->assertSame($owner->company_id, $user->company_id);
        $this->assertTrue($user->assignedRoles()->whereKey($buyer->id)->exists());
        $this->assertFalse($user->isPlatformAdmin());
        $this->post('/en/users', ['name' => 'New Owner', 'email' => 'newowner@example.test', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'new_company' => 'New Business'])->assertSessionHas('success');
        $newOwner = User::where('email', 'newowner@example.test')->firstOrFail();
        $this->assertSame('New Business', $newOwner->company->name);
        $this->assertTrue($newOwner->assignedRoles()->where('name', 'Owner')->exists());
        $this->assertDatabaseHas('admin_actions', ['action' => 'user.created', 'subject_id' => $newOwner->id]);
    }

    public function test_admin_rejects_user_role_from_another_company_or_platform(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $other = $this->owner('other@example.test');
        $platformRole = Role::where('company_id', 0)->firstOrFail();
        foreach ([$this->roleFor($other, 'Buyer')->id, $platformRole->id] as $roleId) {
            $this->actingAs($admin)->post('/en/users', ['name' => 'User', 'email' => 'bad@example.test', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'company_id' => $owner->company_id, 'role' => $roleId])->assertSessionHasErrors('role');
        }
        $this->assertDatabaseMissing('users', ['email' => 'bad@example.test']);
    }

    public function test_deactivated_users_cannot_log_in_or_use_existing_sessions(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $buyer = $this->roleFor($owner, 'Buyer');
        $user = $owner->company->users()->create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'SecurePass123']);
        setPermissionsTeamId($owner->company_id);
        $user->assignRole($buyer);
        setPermissionsTeamId(null);
        $this->actingAs($admin)->put('/en/users/'.$user->id, ['name' => $user->name, 'email' => $user->email, 'role' => $buyer->id, 'is_active' => '0'])->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePass123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user->fresh())->get('/en/dashboard')->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_admin_can_update_own_password_but_cannot_disable_admin_or_remove_last_owner(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->actingAs($admin)->put('/en/users/'.$admin->id, ['name' => 'Renamed Admin', 'email' => $admin->email, 'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123', 'is_active' => '1'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('ChangedPass123', $admin->fresh()->password));
        $this->put('/en/users/'.$admin->id, ['name' => $admin->name, 'email' => $admin->email, 'is_active' => '0'])->assertSessionHasErrors('is_active');
        $this->put('/en/users/'.$owner->id, ['name' => $owner->name, 'email' => $owner->email, 'role' => $this->roleFor($owner, 'Buyer')->id, 'is_active' => '1'])->assertSessionHasErrors('role');
        $this->delete('/en/users/'.$admin->id)->assertSessionHas('error');
        $this->delete('/en/users/'.$owner->id)->assertSessionHas('error');
    }

    public function test_admin_can_delete_unused_customer_and_assigned_roles_are_removed(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $user = $owner->company->users()->create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'SecurePass123']);
        setPermissionsTeamId($owner->company_id);
        $user->assignRole($this->roleFor($owner, 'Buyer'));
        setPermissionsTeamId(null);
        $this->actingAs($admin)->delete('/en/users/'.$user->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);
    }

    public function test_admin_role_management_keeps_permissions_scoped_and_protects_admin_owner(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->actingAs($admin)->post('/en/access-roles', ['name' => 'Purchasing', 'company_id' => $owner->company_id, 'permissions' => ['view dashboard', 'approve orders']])->assertSessionHas('success');
        $role = Role::where('name', 'Purchasing')->firstOrFail();
        $this->get('/en/access-roles/'.$role->id.'/edit')->assertOk();
        $this->put('/en/access-roles/'.$role->id, ['name' => 'Purchasing Lead', 'company_id' => 0, 'permissions' => ['view dashboard']])->assertSessionHas('success');
        $this->assertSame($owner->company_id, $role->fresh()->company_id);
        $this->post('/en/access-roles', ['name' => 'Escalation', 'company_id' => $owner->company_id, 'permissions' => ['admin.users']])->assertSessionHasErrors('permissions.0');
        $this->post('/en/access-roles', ['name' => 'Escalation', 'company_id' => 0, 'permissions' => ['view dashboard']])->assertSessionHasErrors('company_id');
        $platformRole = Role::where('company_id', 0)->firstOrFail();
        $this->put('/en/access-roles/'.$platformRole->id, ['name' => 'Renamed', 'permissions' => ['view dashboard']])->assertForbidden();
        $this->delete('/en/access-roles/'.$this->roleFor($owner, 'Owner')->id)->assertForbidden();
        $buyer = $this->roleFor($owner, 'Buyer');
        $this->put('/en/access-roles/'.$buyer->id, ['name' => 'Buyer', 'permissions' => ['view dashboard']])->assertSessionHas('success');
        $this->delete('/en/access-roles/'.$role->id)->assertSessionHas('success');
    }

    public function test_admin_cannot_delete_a_role_assigned_in_a_different_team_context(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        setPermissionsTeamId($owner->company_id);
        $role = Role::create(['name' => 'Custom', 'company_id' => $owner->company_id, 'guard_name' => 'web']);
        $role->syncPermissions(['view dashboard']);
        $owner->assignRole($role);
        setPermissionsTeamId(null);
        $this->actingAs($admin)->delete('/en/access-roles/'.$role->id)->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_admin_can_process_orders_from_other_companies_with_valid_transitions_only(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $order = $this->order($owner);
        $this->actingAs($admin)->patch('/en/order-fulfillment/'.$order->id, ['status' => 'shipped'])->assertSessionHasErrors('status');
        foreach (['approved', 'processing', 'shipped', 'delivered'] as $status) {
            $this->patch('/en/order-fulfillment/'.$order->id, ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $order->fresh()->status);
        }
        $this->patch('/en/order-fulfillment/'.$order->id, ['status' => 'approved'])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('admin_actions', 4);
        $this->assertSame(11500, $order->fresh()->total);
        $this->actingAs($owner)->get('/orders?status=delivered')->assertOk()->assertSee($order->number);
    }

    public function test_admin_can_grant_access_suspend_and_restore_without_faking_billing(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $data = ['name' => $owner->company->name, 'plan' => 'growth', 'trial_ends_at' => now()->subDay()->toDateTimeString(), 'access_granted_until' => now()->addMonth()->toDateTimeString(), 'is_suspended' => '0', 'reason' => 'Complimentary access for onboarding.'];
        $this->actingAs($admin)->patch('/en/subscriptions/'.$owner->company_id, $data)->assertSessionHas('success');
        $company = $owner->company->fresh();
        $this->assertTrue($company->hasAccess());
        $this->assertNull($company->stripe_subscription_id);
        $this->assertSame('Complimentary access', $company->statusLabel());
        $this->actingAs($owner)->get('/en/dashboard')->assertOk();
        $this->get('/subscription')->assertSee('Complimentary workspace access');
        $this->actingAs($admin)->patch('/en/subscriptions/'.$company->id, [...$data, 'is_suspended' => '1', 'reason' => 'Workspace temporarily suspended.'])->assertSessionHas('success');
        $this->assertFalse($company->fresh()->hasAccess());
        $this->assertSame('Suspended', $company->fresh()->statusLabel());
        $this->actingAs($owner)->get('/en/dashboard')->assertRedirect('/subscription');
        $this->post('/subscription/checkout', ['plan' => 'growth'])->assertSessionHas('error');
        $this->actingAs($admin)->patch('/en/subscriptions/'.$company->id, [...$data, 'access_granted_until' => '', 'is_suspended' => '0', 'reason' => 'Removing complimentary access.'])->assertSessionHas('success');
        $this->assertFalse($company->fresh()->hasAccess());
        $this->assertDatabaseCount('admin_actions', 3);
    }

    public function test_subscription_changes_require_a_reason_and_connected_plan_uses_provider(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $owner->company->update(['stripe_subscription_id' => 'sub_real']);
        $data = ['name' => $owner->company->name, 'plan' => 'starter', 'trial_ends_at' => now()->addWeek()->toDateTimeString(), 'is_suspended' => '0'];
        $this->actingAs($admin)->patch('/en/subscriptions/'.$owner->company_id, $data)->assertSessionHasErrors('reason');
        $this->patch('/en/subscriptions/'.$owner->company_id, [...$data, 'reason' => 'Requesting a plan change.'])->assertSessionHasErrors('plan');
        $this->assertSame('growth', $owner->company->fresh()->plan);
        $this->assertDatabaseCount('admin_actions', 0);
    }

    public function test_cli_promotion_preserves_password_and_company_roles_and_is_idempotent(): void
    {
        $owner = $this->owner();
        $hash = $owner->password;
        $this->artisan('lawazem:admin', ['email' => $owner->email])->assertSuccessful();
        $this->artisan('lawazem:admin', ['email' => $owner->email])->assertSuccessful();
        $this->assertTrue($owner->isPlatformAdmin());
        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertTrue($owner->assignedRoles()->where('name', 'Owner')->exists());
        $this->assertDatabaseCount('model_has_roles', 2);
        $this->assertNull(getPermissionsTeamId());
    }

    public function test_admin_activity_never_stores_passwords(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->actingAs($admin)->put('/en/users/'.$owner->id, ['name' => $owner->name, 'email' => $owner->email, 'role' => $this->roleFor($owner,'Owner')->id, 'is_active' => '1', 'password' => 'SecretPass123', 'password_confirmation' => 'SecretPass123'])->assertSessionHas('success');
        $json = AdminAction::firstOrFail()->toJson();
        $this->assertStringNotContainsString('SecretPass123',$json);
        $this->assertStringNotContainsString('$2y$',$json);
    }
}
