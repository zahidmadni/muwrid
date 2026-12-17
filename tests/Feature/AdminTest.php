<?php

namespace Tests\Feature;

use App\Mail\SubscriptionPackageCode;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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
            'price' => 4321, 'price_from' => 0, 'featured' => 0, 'active' => 1, 'position' => 25,
            'user_limit' => 24, 'inventory_limit' => 6, 'credit_limit' => '2500.50',
            'features_en' => "Shared reporting\nPriority support", 'features_ar' => "تقارير مشتركة\nدعم ذو أولوية",
            'comparison' => collect(config('pricing.comparison'))->except(['users', 'locations'])->map(fn () => 'Yes')->all(),
        ];

        $this->post($url, array_replace($data, ['features_ar' => 'تقارير مشتركة']))
            ->assertSessionHasErrors('features_ar');
        $this->post($url, $data)->assertRedirect($index);
        $plan = PricingPlan::where('code', 'team-pro')->firstOrFail();
        $this->assertSame('2500.50', $plan->credit_limit);

        $this->get('/en/pricing')->assertOk()->assertSee('Team Pro')->assertSee('4,321')->assertSee('Shared reporting');
        $this->get('/en')->assertOk()->assertSee('4,321');
        $this->get('/ar/pricing')->assertOk()->assertSee('فريق برو');
        $this->get('/en/contact?package=team-pro')->assertOk()->assertSee('I am interested in the Team Pro package.');
        $this->get($url.'/'.$plan->id.'/edit')->assertOk()->assertSee('Team Pro')->assertDontSee('Show on public pricing');
        $edit = $url.'/'.$plan->id.'/edit';
        $previous = PricingPlan::where('featured', true)->sole();
        $this->put($url.'/'.$plan->id, array_replace($data, ['price' => 4567, 'featured' => 1]))->assertRedirect($edit)
            ->assertSessionHas('success', __('dashboard.pricing_plan_updated'));
        $this->get($edit)->assertOk()->assertSee('Pricing plan updated.')->assertSee('data-success-toast', false);
        $this->get($edit)->assertOk()->assertDontSee('Pricing plan updated.')
            ->assertSee('Recent changes')->assertSee(auth()->user()->name)
            ->assertSeeInOrder(['Version 2', 'Annual price in Saudi riyals', '4,321', '4,567', 'Version 1']);
        AdminAction::whereMorphedTo('subject', $plan)->oldest('id')->firstOrFail()->update(['actor_id' => null]);
        $this->get($edit)->assertOk()->assertSee('System / former administrator');
        $this->get($url.'/'.$previous->id.'/edit')->assertOk()->assertSee('Version 1');
        $this->assertFalse($previous->fresh()->featured);
        $this->assertTrue(PricingPlan::where('featured', true)->sole()->is($plan));
        $this->get('/en/pricing')->assertOk()->assertSee('4,567')->assertDontSee('4,321');

        $this->put($url.'/'.$plan->id, array_replace($data, ['active' => 0]))->assertRedirect($edit);
        $this->assertDatabaseHas('pricing_plans', ['id' => $plan->id, 'active' => false, 'published' => false]);
        $this->get($index)->assertOk()->assertSee('Inactive')->assertSee('Team Pro');
        $this->get('/en/pricing')->assertOk()->assertDontSee('Team Pro');
        $this->get('/en/contact?package=team-pro')->assertOk()->assertDontSee('I am interested in the Team Pro package.');
        $this->get($index.'?search=team-pro&status=inactive')->assertOk()
            ->assertSee('Team Pro')->assertSee('Inactive');
        $this->get($index.'?search=team-pro&status=active')->assertOk()
            ->assertSee('No plans found.')->assertDontSee('Team Pro');
        $this->get('/ar/pricing-editor?search='.rawurlencode('فريق برو'))->assertOk()
            ->assertSee('فريق برو')->assertSee('إدارة الأسعار');
        $this->get('/en/pricing')->assertOk()->assertDontSee('Team Pro');
        $this->get('/en/contact?package=team-pro')->assertOk()->assertDontSee('I am interested in the Team Pro package.');
        $this->assertDatabaseHas('pricing_plans', ['id' => $plan->id, 'published' => false]);
        $this->put($url.'/'.$plan->id, $data)->assertRedirect($edit);
        $this->get('/en/pricing')->assertOk()->assertSee('Team Pro');
        $this->delete($url.'/'.$plan->id)->assertRedirect($index);
        $this->assertDatabaseMissing('pricing_plans', ['id' => $plan->id]);
        $this->assertDatabaseHas('admin_actions', ['action' => 'pricing.plan.deleted', 'subject_id' => $plan->id]);
    }

    public function test_plan_history_paginates_saved_versions_in_descending_order(): void
    {
        $this->actingAs($this->admin());
        $plan = PricingPlan::where('code', 'growth')->firstOrFail();
        $url = '/en/pricing-editor/plans/'.$plan->id.'/edit';

        for ($version = 1; $version <= 12; $version++) {
            AdminAction::record('pricing.plan.saved', $plan, 'Updated public pricing.', [
                'before' => ['position' => $version - 1],
                'after' => ['position' => $version],
            ]);
        }

        $this->get($url)->assertOk()->assertSeeInOrder(['Version 12', 'Version 3'])
            ->assertSee('history_page=2#plan-history', false);
        $this->get($url.'?history_page=2')->assertOk()->assertSeeInOrder(['Version 2', 'Version 1'])
            ->assertDontSee('Version 12')->assertSee('history_page=1#plan-history', false);
        $this->get($url.'?history_page=2', ['X-Plan-History' => '1'])->assertOk()
            ->assertSee('id="plan-history"', false)->assertSeeInOrder(['Version 2', 'Version 1'])
            ->assertDontSee('class="plan-form"', false);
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
        foreach (['/en/users', '/en/users/create', '/en/products', '/en/products/create', '/en/access-roles', '/en/access-roles/create', '/en/order-fulfillment', '/en/subscriptions', '/en/buyers/'.$owner->id, '/en/order-fulfillment/'.$order->id] as $url) {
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
        foreach (['/en/dashboard', '/en/users', '/en/users/create', '/en/users/'.$admin->id.'/edit', '/en/buyers/'.$owner->id, '/en/products', '/en/catalogue/products/create', '/en/catalogue/products/'.$product->id.'/edit', '/en/access-roles', '/en/access-roles/create', '/en/access-roles/'.$role->id.'/edit', '/en/order-fulfillment', '/en/order-fulfillment/'.$order->id, '/en/subscriptions', '/en/subscriptions/'.$owner->company_id.'/edit'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->assertNull(getPermissionsTeamId());
        }
        $this->post('/logout')->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_dashboard_operations_use_real_order_dates_and_current_month(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        $admin = $this->admin();
        $buyer = $this->owner();
        $this->order($buyer)->update(['created_at' => now()->subHours(49)]);
        $this->order($buyer)->update(['created_at' => now()->subHours(25)]);
        $this->order($buyer)->update(['status' => 'cancelled', 'created_at' => now()->subHours(60)]);
        $delivered = $this->order($buyer);
        $delivered->update(['status' => 'shipped', 'created_at' => now()->subMonth()]);
        $this->actingAs($admin)->patch('/en/order-fulfillment/'.$delivered->id, ['status' => 'delivered'])->assertSessionHas('success');

        $this->getJson('/en/admin-dashboard/data?period=month&date=2026-10-01')->assertOk()
            ->assertJsonPath('operations.month', 'November 2026')
            ->assertJsonPath('operations.metrics.monthOrders', 3)
            ->assertJsonPath('operations.metrics.totalOrders', 4)
            ->assertJsonPath('operations.metrics.over24', 2)
            ->assertJsonPath('operations.metrics.over48', 1)
            ->assertJsonPath('operations.metrics.monthSales', 11500)
            ->assertJsonPath('operations.days.7.received', 23000)
            ->assertJsonPath('operations.days.9.delivered', 11500);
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
        $this->get('/en/workspace-overview')->assertRedirect('/en/subscription');
    }

    public function test_admin_creates_updates_and_hides_products_from_customer_catalog(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->actingAs($admin)->post('/en/products', $this->productData())->assertRedirect('/en/products');
        $product = Product::where('sku', 'ADMIN-001')->firstOrFail();
        $this->assertSame(1235, $product->price);
        $this->actingAs($owner)->get('/en/marketplace')->assertSee('Admin Product');
        $this->actingAs($admin)->put('/en/products/'.$product->id, $this->productData(['name' => 'Hidden Product', 'active' => '0', 'price' => '23.99']))->assertSessionHas('success');
        $this->assertSame(2399, $product->fresh()->price);
        $this->actingAs($owner)->get('/en/marketplace')->assertDontSee('Hidden Product');
        $this->post('/en/cart/'.$product->id, ['quantity' => 1])->assertNotFound();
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

    public function test_order_date_filter_uses_riyadh_days(): void
    {
        $admin = $this->admin();
        $buyer = $this->owner();
        // Stored times are wall times in the app's time zone: a day runs from 00:00 to 23:59.
        $early = $this->order($buyer);
        $early->forceFill(['created_at' => '2026-12-15 01:30:00'])->save();
        $before = $this->order($buyer);
        $before->forceFill(['created_at' => '2026-12-14 23:59:00'])->save();
        $late = $this->order($buyer);
        $late->forceFill(['created_at' => '2026-12-15 23:59:00'])->save();
        $next = $this->order($buyer);
        $next->forceFill(['created_at' => '2026-12-16 00:00:00'])->save();

        $ids = fn (string $query) => collect($this->actingAs($admin)->getJson('/en/order-fulfillment?'.$query)->assertOk()->json('data'))->pluck('id')->sort()->values()->all();
        $this->assertSame([$early->id, $late->id], $ids('date_from=2026-12-15&date_to=2026-12-15'));
        $this->assertSame([$early->id, $late->id, $next->id], $ids('date_from=2026-12-15'));
        $this->assertSame([$before->id], $ids('date_to=2026-12-14'));
    }

    public function test_order_workspace_filters_exports_and_updates_valid_orders_atomically(): void
    {
        $endpoint = '/en/order-fulfillment';
        $admin = $this->admin();
        $buyer = $this->owner();
        $first = $this->order($buyer);
        $second = $this->order($buyer);
        $second->update(['status' => 'shipped', 'total' => 22800]);

        $this->actingAs($buyer)->getJson($endpoint)->assertForbidden();
        $this->actingAs($admin)->get($endpoint)->assertOk()->assertSee('admin-orders-workspace');
        $this->getJson($endpoint.'?q=Company%20Owner&amount_min=100.00&amount_max=120.00&status=pending')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('counts.pending', 1)->assertJsonPath('summary.value', 11500);

        $this->patchJson($endpoint.'/bulk', ['ids' => [$first->id, $second->id], 'status' => 'approved'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('pending', $first->fresh()->status);
        $this->patchJson($endpoint.'/bulk', ['ids' => [$first->id], 'status' => 'approved'])->assertNoContent();
        $this->getJson($endpoint.'/'.$first->id)->assertOk()->assertJsonPath('status', 'approved')
            ->assertJsonPath('timeline.0.status', 'approved')->assertJsonPath('timeline.0.state', 'current')
            ->assertJsonPath('timeline.1.state', 'upcoming')->assertJsonCount(4, 'timeline')->assertJsonPath('item_count', 0);
        config(['filesystems.disks.r2.url' => 'https://cdn.example.test']);
        $filename = '12345678-1234-4234-9234-123456789abc.png';
        $product = Product::create([
            'name' => 'Paper', 'sku' => 'DRAWER-01', 'category' => 'Office', 'price' => 100,
            'description' => 'Office supplies', 'unit' => 'piece', 'illustration' => 'box', 'color' => 'green',
        ]);
        $photo = $product->galleryImages()->create([
            'uploaded_by' => $admin->id, 'path' => 'r2:products/'.$filename, 'mime' => 'image/png',
        ]);
        $product->update(['gallery_ids' => [$photo->id]]);
        $second->items()->create(['product_id' => $product->id, 'name' => 'Paper', 'quantity' => 1, 'price' => 100]);

        $this->getJson($endpoint.'/'.$second->id)->assertOk()->assertJsonPath('timeline.0.state', 'completed')
            ->assertJsonPath('timeline.0.at', null)->assertJsonPath('timeline.2.status', 'shipped')
            ->assertJsonPath('timeline.2.state', 'current')->assertJsonPath('timeline.3.state', 'upcoming')
            ->assertJsonPath('items.0.image', 'https://cdn.example.test/products/thumb/'.$filename);
        $this->get($endpoint.'/'.$first->id.'?print=1')->assertOk()->assertSee($first->number);

        $file = $this->get($endpoint.'/export?status=approved')->assertOk()->assertDownload('orders.csv');
        $this->assertStringContainsString($first->number, $file->streamedContent());
        $this->assertStringNotContainsString($second->number, $file->streamedContent());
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
        $this->actingAs($owner)->get('/en/orders?status=delivered')->assertOk()->assertSee($order->number);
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
        $this->get(route('subscription'))->assertSee('Complimentary workspace access');
        $this->actingAs($admin)->patch('/en/subscriptions/'.$company->id, [...$data, 'is_suspended' => '1', 'reason' => 'Workspace temporarily suspended.'])->assertSessionHas('success');
        $this->assertFalse($company->fresh()->hasAccess());
        $this->assertSame('Suspended', $company->fresh()->statusLabel());
        $this->actingAs($owner)->get('/en/dashboard')->assertRedirect(route('subscription'));
        $this->post(route('subscription.checkout'), ['plan' => 'growth'])->assertSessionHas('error');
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

    public function test_buyer_summary_shows_scoped_metrics_and_is_read_only(): void
    {
        $buyer = $this->owner();
        $otherBuyer = $this->owner('other-buyer@example.test');
        $admin = $this->admin();
        $order = $this->order($buyer);
        $otherOrder = $this->order($otherBuyer);
        DB::table('website_inquiries')->insert([
            ['type' => 'quote', 'email' => $buyer->email, 'status' => 'new', 'name' => 'Buyer', 'message' => 'Open RFQ'],
            ['type' => 'quote', 'email' => $buyer->email, 'status' => 'closed', 'name' => 'Buyer', 'message' => 'Closed RFQ'],
            ['type' => 'quote', 'email' => $otherBuyer->email, 'status' => 'new', 'name' => 'Other', 'message' => 'Other RFQ'],
        ]);
        foreach ([
            [$buyer, 'Older buyer subscription entry'],
            [$buyer, 'Buyer plan reviewed'],
            [$otherBuyer, 'Other company subscription'],
            [$buyer, 'Buyer access renewed'],
            [$buyer, 'Recent buyer subscription entry'],
        ] as [$account, $reason]) {
            $this->actingAs($admin);
            AdminAction::record('subscription.updated', $account->company, 'Updated subscription.', [
                'before' => ['plan' => 'starter'], 'after' => ['plan' => 'growth'], 'reason' => $reason,
            ]);
        }
        $summary = route('admin.buyers.show', $buyer);
        $this->actingAs($buyer)->get($summary)->assertForbidden();
        $this->actingAs($admin)->get($summary)->assertOk()
            ->assertViewHas('history', fn ($history) => $history->pluck('id')->all() === [$order->id])
            ->assertViewHas('recentRfqs', fn ($rfqs) => $rfqs->pluck('status')->all() === ['new'])
            ->assertSee($order->number)->assertDontSee($otherOrder->number)
            ->assertSee('images/saudi-riyal.svg')->assertSee('Buyer summary')->assertSee('Subscription history')->assertSee('Plan changed from Starter to Growth')
            ->assertSee('Buyer plan reviewed')->assertDontSee('Older buyer subscription entry')
            ->assertSee('Latest three changes')->assertDontSee('Other company subscription')
            ->assertSeeInOrder([
                'Member since', 'Wallet balance', 'Outstanding credit', 'id="buyer-plan"',
                'data-dialog-open="buyer-subscription-history"', 'data-dialog-open="subscription-manage"', '</header>', 'id="buyer-orders"',
            ], false)->assertSee('Wallet balance')->assertSee('Outstanding credit')->assertSee(__('buyers.wallet_definition'))
            ->assertDontSee(route('admin.users.update', $buyer))
            ->assertDontSee('Update password')->assertDontSee('Save user');
        $this->get($summary.'/edit')->assertRedirect($summary);
        $history = route('admin.subscriptions.history', ['company' => $buyer->company, 'buyer' => $buyer->id]);
        $this->get($history)->assertOk()->assertSee('Older buyer subscription entry')
            ->assertDontSee('Other company subscription')->assertSee($summary.'#buyer-plan');
        $this->actingAs($buyer)->get($history)->assertForbidden();
    }

    public function test_buyer_order_history_filters_paginates_and_reports_committed_value(): void
    {
        $buyer = $this->owner();
        $otherBuyer = $this->owner('other-buyer@example.test');
        $admin = $this->admin();
        $approved = $this->order($buyer);
        $approved->update(['status' => 'approved']);
        $rejected = $this->order($buyer);
        $rejected->update(['status' => 'rejected']);
        $other = $this->order($otherBuyer);
        for ($index = 0; $index < 9; $index++) {
            $this->order($buyer);
        }

        $url = route('admin.buyers.show', $buyer);
        $this->actingAs($buyer)->get($url, ['X-Buyer-Orders' => '1'])->assertForbidden();
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertViewHas('buyerPurchases', null)
            ->assertViewHas('recentRfqs', fn ($rfqs) => $rfqs->isEmpty())
            ->assertViewHas('history', fn ($history) => $history->count() === 10 && $history->hasMorePages());
        $this->get($url.'?page=2', ['X-Buyer-Orders' => '1'])->assertOk()
            ->assertViewIs('admin.users.buyer-orders')->assertSee($approved->number)->assertDontSee($other->number);
        $this->get($url.'?status=rejected', ['X-Buyer-Orders' => '1'])->assertOk()
            ->assertSee($rejected->number)->assertDontSee($approved->number);
        $this->get($url.'?'.http_build_query(['q' => $other->number]), ['X-Buyer-Orders' => '1'])->assertOk()
            ->assertSee('No orders match these filters.');
    }

    public function test_buyer_product_cards_use_only_their_delivered_orders(): void
    {
        $buyer = $this->owner();
        $otherBuyer = $this->owner('other-buyer@example.test');
        $admin = $this->admin();
        $this->seed();
        [$favorite, $latestProduct, $pendingProduct] = Product::orderBy('id')->limit(3)->get()->all();
        $olderSale = $this->order($buyer);
        $olderSale->update(['status' => 'delivered', 'updated_at' => now()->subDays(2)]);
        $latestSale = $this->order($buyer);
        $latestSale->update(['status' => 'delivered', 'updated_at' => now()->subDay()]);
        $pending = $this->order($buyer);
        $otherSale = $this->order($otherBuyer);
        $otherSale->update(['status' => 'delivered']);

        foreach ([[$olderSale, $favorite, 8], [$latestSale, $latestProduct, 2], [$pending, $pendingProduct, 50], [$otherSale, $latestProduct, 100]] as [$order, $product, $quantity]) {
            $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'quantity' => $quantity, 'price' => $product->price]);
        }

        $this->actingAs($admin)->get(route('admin.buyers.show', $buyer))->assertOk()
            ->assertSee('Last sale')->assertSee('Most purchased')
            ->assertSee($favorite->name)->assertSee($latestProduct->name)->assertDontSee($pendingProduct->name)
            ->assertViewHas('buyerPurchases', fn ($purchases) => $purchases['sale']->is($latestSale)
                && $purchases['mostPurchased']->pluck('product_id')->all() === [$favorite->id, $latestProduct->id]
                && $purchases['mostPurchased']->pluck('quantity')->map(fn ($quantity) => (int) $quantity)->all() === [8, 2]);
    }

    public function test_delegated_subscription_permissions_are_independent_and_record_the_actor(): void
    {
        Mail::fake();
        $buyer = $this->owner();
        $company = $buyer->company;
        $company->update(['plan' => 'starter']);
        $admin = $this->admin();
        $staff = User::factory()->create(['name' => 'Renewal Specialist']);
        $edit = route('admin.subscriptions.edit', $company);
        $package = route('admin.subscriptions.change-plan', $company);
        $sendCode = route('admin.subscriptions.package-code', $company);

        $this->actingAs($admin)->get(route('admin.platform-roles.create'))->assertOk()
            ->assertSee('subscriptions.renew')->assertSee('subscriptions.change-plan');
        $this->post(route('admin.platform-roles.store'), [
            'name' => 'Renewals', 'permissions' => ['subscriptions.renew'],
        ])->assertSessionHas('success');
        $role = Role::where('company_id', PlatformAccess::TEAM_ID)->where('name', 'Renewals')->firstOrFail();
        $this->put(route('admin.platform-roles.assign', $role), ['email' => $staff->email, 'assigned' => true])
            ->assertSessionHas('success');

        $this->actingAs($staff)->get(route('dashboard'))->assertRedirect(route('admin.subscriptions.index'));
        $this->get($edit)->assertOk()->assertSee('name="renew_until"', false)->assertDontSee('name="package"', false);
        $this->patch($package, ['package_code' => '0000'])->assertSessionHasErrors('package_code');
        $this->post($sendCode, ['package' => 'growth', 'package_reason' => 'Requested package change'])->assertForbidden();
        $this->get(route('admin.pricing.index'))->assertForbidden();
        $this->from($edit)->post($sendCode, [
            'renew_until' => now()->addMonth()->toDateString(), 'package_reason' => 'Customer trial extension',
        ])->assertRedirect($edit)->assertSessionHas('open_subscription_package');
        $this->assertNull($company->fresh()->access_granted_until);
        $this->from($edit)->patch($package, ['package_code' => Mail::sent(SubscriptionPackageCode::class)->last()->code])
            ->assertSessionHas('success');
        $this->assertNull($company->fresh()->stripe_subscription_id);
        $this->assertNotNull($company->fresh()->access_granted_until);
        $this->assertDatabaseHas('admin_actions', ['action' => 'subscription.renewed', 'actor_id' => $staff->id, 'subject_id' => $company->id]);
        $this->get($edit)->assertOk()->assertSee('Changed by Renewal Specialist')->assertSee('Customer trial extension');

        $this->actingAs($admin)->put(route('admin.platform-roles.update', $role), [
            'name' => 'Package manager', 'permissions' => ['subscriptions.change-plan'],
        ])->assertSessionHas('success');
        $this->actingAs($staff)->post($sendCode, ['renew_until' => now()->addMonths(2)->toDateString(), 'package_reason' => 'Unauthorized renewal'])->assertForbidden();
        $this->from($edit)->patch($package, ['package_code' => '0000'])->assertSessionHasErrors('package_code');
        $this->from($edit)->post($sendCode, [
            'package' => 'growth', 'package_reason' => 'Approved package change',
        ])->assertRedirect($edit)->assertSessionHas('open_subscription_package');
        Mail::assertSent(SubscriptionPackageCode::class, fn ($mail) => $mail->hasTo($staff->email));
        $code = Mail::sent(SubscriptionPackageCode::class)->last()->code;
        $this->assertMatchesRegularExpression('/^[0-9]{4}$/', $code);
        $this->get($edit)->assertOk()->assertSee('Four-digit verification code')->assertSee('data-dialog-auto-open', false);
        $this->patch($package, ['package_code' => $code === '0000' ? '0001' : '0000'])->assertSessionHasErrors('package_code');
        $this->assertSame('starter', $company->fresh()->plan);
        $this->from($edit)->patch($package, ['package_code' => $code, 'package' => 'starter'])
            ->assertRedirect($edit)->assertSessionHas('success');
        $this->patch($package, ['package_code' => $code])->assertSessionHasErrors('package_code');
        $this->assertSame('growth', $company->fresh()->plan);
        $this->assertDatabaseHas('admin_actions', ['action' => 'subscription.plan_changed', 'actor_id' => $staff->id, 'subject_id' => $company->id]);

        $summary = route('admin.buyers.show', $buyer);
        $this->actingAs($admin)->get($summary)->assertOk()
            ->assertSee($sendCode)
            ->assertSeeInOrder(['id="subscription-manage"', 'name="package"', 'name="renew_until"', '</dialog>'], false)
            ->assertSee(__('buyers.access_ends'))->assertDontSee('Expired at')->assertDontSee('Complimentary access')
            ->assertSee('Changed by Renewal Specialist')->assertSee('Plan changed from Starter to Growth');
        $this->from($summary)->post($sendCode, [
            'package' => 'starter', 'renew_until' => now()->addMonths(2)->toDateString(), 'package_reason' => 'Updated from Buyer 360',
        ])->assertRedirect($summary)->assertSessionHas('open_subscription_package');
        Mail::assertSent(SubscriptionPackageCode::class, fn ($mail) => $mail->hasTo($admin->email));
        $this->from($summary)->patch($package, ['package_code' => Mail::sent(SubscriptionPackageCode::class)->last()->code])
            ->assertRedirect($summary)->assertSessionHas('success');
        $this->assertSame(now()->addMonths(2)->toDateString(), $company->fresh()->access_granted_until->toDateString());
        $this->get($summary)->assertOk()->assertSee('Updated from Buyer 360')
            ->assertSee('Plan changed from Growth to Starter');
    }

    public function test_package_code_can_only_be_resent_after_expiry(): void
    {
        Mail::fake();
        $this->app->detectEnvironment(fn () => 'local');
        $this->withSession(['_token' => 'local-test-token'])->withHeader('X-CSRF-TOKEN', 'local-test-token');
        $buyer = $this->owner();
        $buyer->company->update(['plan' => 'starter']);
        $summary = route('admin.buyers.show', $buyer);
        $sendCode = route('admin.subscriptions.package-code', $buyer->company);
        $data = ['package' => 'growth', 'package_reason' => 'Requested package change'];

        $this->actingAs($this->admin())->from($summary)->post($sendCode, $data)->assertRedirect($summary);
        $this->assertMatchesRegularExpression('/data-otp-resend\s+hidden/', $this->get($summary)->getContent());
        $this->post($sendCode, $data)->assertSessionHas('open_subscription_package');
        Mail::assertSentCount(1);

        $this->travel(5)->minutes();
        $this->assertDoesNotMatchRegularExpression('/data-otp-resend\s+hidden/', $this->get($summary)->assertSee('name="package"', false)->getContent());
        $this->post($sendCode, $data)->assertSessionHasNoErrors();
        Mail::assertSentCount(2);
        $code = Mail::sent(SubscriptionPackageCode::class)->last()->code;
        $this->assertSame($code, DB::table('subscription_package_challenges')->value('otp_code'));
        $storedCode = DB::table('subscription_package_challenges')->value('encrypted_code');
        $this->assertNotSame($code, $storedCode);
        $this->assertSame($code, \Illuminate\Support\Facades\Crypt::decryptString($storedCode));
        $this->app['session']->flush();
        $this->withSession(['_token' => 'local-test-token']);
        $response = $this->get($summary)->assertDontSee('Verify pending change');
        $this->assertMatchesRegularExpression('/data-package-otp="[0-9]+"\s+hidden/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/data-otp-resend\s+hidden/', $response->getContent());
        $this->patch(route('admin.subscriptions.change-plan', $buyer->company), ['package_code' => $code])
            ->assertSessionHas('success');
        $this->assertSame('growth', $buyer->company->fresh()->plan);
        $this->assertDatabaseCount('subscription_package_challenges', 0);
        $this->from($summary)->post($sendCode, [...$data, 'package' => 'starter'])
            ->assertRedirect($summary)->assertSessionHas('open_subscription_package')->assertHeaderMissing('Retry-After');
        Mail::assertSentCount(3);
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
