<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkspaceTest extends TestCase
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
        $user = app(WorkspaceService::class)->create(['name' => 'Test Owner', 'company' => 'Test Company', 'email' => $email, 'password' => 'SecurePass123']);
        setPermissionsTeamId(null);

        return $user;
    }

    private function member(User $owner, string $role = 'Buyer'): User
    {
        setPermissionsTeamId($owner->company_id);
        $user = $owner->company->users()->create(['name' => 'Team Member', 'email' => uniqid().'@example.test', 'password' => 'SecurePass123']);
        $user->assignRole($role);
        setPermissionsTeamId(null);

        return $user;
    }

    private function order(User $user): Order
    {
        return $user->company->orders()->create(['user_id' => $user->id, 'number' => 'TEST-'.uniqid(), 'status' => 'pending', 'department' => 'Operations', 'delivery_address' => 'Riyadh', 'subtotal' => 10000, 'tax' => 1500, 'total' => 11500]);
    }

    public function test_company_owner_gets_the_buyer_sidebar_with_translated_team_links(): void
    {
        $owner = $this->owner();

        foreach (['en' => 'Team members', 'ar' => 'أعضاء الفريق'] as $locale => $label) {
            $this->actingAs($owner)->get("/$locale/team")->assertOk()
                ->assertSee('buyer-sidebar')->assertSee('aria-controls="company-subnav" aria-expanded="true"', false)
                ->assertSee('<span>'.$label.'</span>', false)
                ->assertSee("/$locale/roles")->assertSee("/$locale/settings")
                ->assertDontSee(':count');
        }

        $this->actingAs($this->member($owner))->get('/en/workspace-overview')->assertOk()
            ->assertDontSee('company-subnav')->assertDontSee('/en/team')->assertDontSee(':count');
    }

    public function test_buyer_sidebar_uses_the_shared_account_controls_and_buyer_navigation(): void
    {
        $buyer = $this->member($this->owner());
        $this->actingAs($buyer)->get('/en/workspace-overview')->assertOk()
            ->assertSee('buyer-sidebar')->assertSee('platform-sidebar-profile')
            ->assertSee('aria-controls="buyer-credit-panel"', false)
            ->assertSeeText('Remaining credit limit')->assertSeeText('0 of 0')
            ->assertSee('aria-current="page"', false)->assertSee('/en/marketplace')
            ->assertDontSee('/en/order-fulfillment')
            ->assertDontSee('class="welcome-banner"', false);
        $this->get('/ar/workspace-overview')->assertOk()->assertSee('dir="rtl"', false)->assertSee('buyer-sidebar')
            ->assertSeeText('الحد الائتماني المتبقي');

        PricingPlan::where('code', 'growth')->sole()->update(['credit_limit' => '2500.50']);
        $buyer->company()->update(['plan' => 'growth']);
        $this->actingAs($buyer->fresh())->get('/en/workspace-overview')->assertOk()->assertSeeText('0 of 2,500.50');

        $buyer->company()->update(['plan' => 'starter']);
        $this->actingAs($buyer->fresh())->get('/en/workspace-overview')->assertOk()->assertSeeText('0 of 0');
    }

    public function test_public_pages_render_and_dashboard_requires_login(): void
    {
        foreach (['/en', '/en/login', '/en/register', '/en/forgot-password', '/en/terms', '/en/reset-password/example?email=a@example.test'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/en/dashboard')->assertRedirect('/en/login');
    }

    public function test_registration_requires_a_code_before_the_buyer_trial_starts(): void
    {
        $this->freezeTime();
        app()->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/register', ['name' => 'New Owner', 'company' => 'New Company', 'email' => 'new@example.test', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'terms' => '1'])
            ->assertRedirect('/en/verify-registration');
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('SecurePass123', $user->password));
        $this->assertTrue($user->needsRegistrationVerification());
        $this->assertFalse($user->company->onTrial());
        $this->get('/en/dashboard')->assertRedirect('/en/verify-registration');
        $this->get('/en/marketplace')->assertRedirect('/en/verify-registration');
        $this->postJson('/en/orders', [])->assertForbidden();

        $code = \App\Models\BuyerRegistrationVerification::findOrFail($user->id)->local_code;
        $this->get('/en/verify-registration')->assertOk()->assertSee($code)->assertHeader('Cache-Control', 'no-store, private');
        $this->travel(2)->minutes();
        $this->postJson('/en/verify-registration', ['otp' => $code])->assertOk()->assertJsonPath('redirect', route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(now()->addDays(14)->timestamp, $user->company()->firstOrFail()->trial_ends_at->timestamp);
        $this->assertDatabaseMissing('buyer_registration_verifications', ['user_id' => $user->id]);
        setPermissionsTeamId($user->company_id);
        $this->assertTrue($user->hasRole('Buyer'));
        $this->assertFalse($user->hasRole('Owner'));
        setPermissionsTeamId(null);
        $this->get('/en/dashboard')->assertOk()->assertSee('Welcome to Mawrid')->assertSee('buyer-sidebar');
    }

    public function test_registration_validates_password_confirmation_terms_and_duplicate_email(): void
    {
        $this->owner();
        $this->post('/register', ['name' => 'N', 'company' => 'C', 'email' => 'owner@example.test', 'password' => 'weak', 'password_confirmation' => 'other'])->assertSessionHasErrors(['email', 'password', 'terms']);
        $this->assertDatabaseCount('companies', 1);
    }

    public function test_login_and_logout_and_invalid_credentials(): void
    {
        $user = $this->owner();
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePass123'])->assertRedirect('/en/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/en/dashboard')->assertOk()->assertViewIs('dashboard.index');
        $this->post('/logout')->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_owner_pages_render_with_real_data(): void
    {
        $user = $this->owner();
        $this->seed();
        $order = $this->order($user);
        foreach (['/en/dashboard', '/en/marketplace', '/en/marketplace?q=paper', '/en/marketplace?category=Technology', '/en/cart', '/en/orders', '/en/orders/'.$order->id, '/en/team', '/en/roles', '/en/settings', '/en/subscription'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_trial_expiry_blocks_procurement_but_keeps_billing_settings_and_logout_accessible(): void
    {
        $this->freezeTime();
        $user = $this->owner();
        $this->travel(14)->days();
        $this->actingAs($user)->get('/en/dashboard')->assertRedirect('/en/subscription');
        $this->get('/en/marketplace')->assertRedirect('/en/subscription');
        $this->get('/en/team')->assertRedirect('/en/subscription');
        $this->get('/en/subscription')->assertOk()->assertSee('has ended');
        $this->get('/en/settings')->assertOk();
        $this->post('/en/orders', [])->assertRedirect('/en/subscription');
    }

    public function test_paid_subscription_access_and_expired_or_failed_payment(): void
    {
        $user = $this->owner();
        $user->company->update(['trial_ends_at' => now()->subDay(), 'stripe_subscription_id' => 'sub_test', 'subscription_status' => 'active', 'subscription_ends_at' => now()->addMonth()]);
        $this->actingAs($user)->get('/en/dashboard')->assertOk();
        $user->company->update(['subscription_status' => 'past_due']);
        $this->get('/en/dashboard')->assertRedirect('/en/subscription');
        $user->company->update(['subscription_status' => 'active', 'subscription_ends_at' => now()->subSecond()]);
        $this->get('/en/dashboard')->assertRedirect('/en/subscription');
    }

    public function test_buyer_cannot_manage_team_roles_billing_or_approve_orders(): void
    {
        $owner = $this->owner();
        $buyer = $this->member($owner);
        $order = $this->order($owner);
        $this->actingAs($buyer)->get('/en/dashboard')->assertOk();
        $this->get('/en/marketplace')->assertOk();
        foreach (['/en/team', '/en/roles'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/en/team', ['name' => 'Bad'])->assertForbidden();
        $this->post('/en/roles', [])->assertForbidden();
        $this->post('/en/subscription/checkout', ['plan' => 'growth'])->assertForbidden();
        $this->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertForbidden();
    }

    public function test_viewer_cannot_change_cart_or_submit_orders(): void
    {
        $owner = $this->owner();
        $viewer = $this->member($owner, 'Viewer');
        $this->seed();
        $this->actingAs($viewer)->get('/en/marketplace')->assertOk();
        $this->post('/en/cart/'.Product::first()->id, ['quantity' => 1])->assertForbidden();
        $this->post('/en/orders', [])->assertForbidden();
    }

    public function test_cart_order_totals_use_database_prices_and_clear_after_submit(): void
    {
        $user = $this->owner();
        $this->seed();
        $product = Product::first();
        $this->actingAs($user)->post('/en/cart/'.$product->id, ['quantity' => 3, 'price' => 1])->assertSessionHas('cart', [$product->id => 3]);
        $this->get('/en/cart')->assertOk()->assertSee($product->name);
        $this->post('/en/orders', ['department' => 'Operations', 'delivery_address' => 'Riyadh', 'subtotal' => 1, 'total' => 1])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame($product->price * 3, $order->subtotal);
        $this->assertSame((int) round($order->subtotal * .15), $order->tax);
        $this->assertSame($order->subtotal + $order->tax, $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertSame($user->company_id, $order->company_id);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => 3, 'price' => $product->price]);
        $this->assertEmpty(session('cart'));
        $this->get('/en/orders/'.$order->id)->assertOk()->assertSee($product->name);
    }

    public function test_cart_quantity_validation_and_empty_checkout(): void
    {
        $user = $this->owner();
        $this->seed();
        $product = Product::first();
        // Stock limits on the cart are now an opt-in catalogue setting ("require stock"); seeded products carry no stock count.
        \App\Models\ProductApprovalSetting::current()->fill(['require_stock' => true])->save();
        $product->update(['stock_quantity' => 10]);
        $this->actingAs($user)->post('/en/cart/'.$product->id, ['quantity' => 100])->assertSessionHasErrors('quantity');
        $this->post('/en/cart/'.$product->id, ['quantity' => -1])->assertSessionHasErrors('quantity');
        $this->post('/en/orders', ['department' => 'Test', 'delivery_address' => 'Riyadh'])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_approval_cannot_be_repeated(): void
    {
        $user = $this->owner();
        $order = $this->order($user);
        $this->actingAs($user)->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $order->fresh()->status);
        $this->patch('/en/orders/'.$order->id, ['status' => 'rejected'])->assertSessionHas('error');
        $this->assertSame('approved', $order->fresh()->status);
    }

    public function test_companies_cannot_read_or_change_each_others_orders_members_and_roles(): void
    {
        $first = $this->owner();
        $second = $this->owner('second@example.test');
        $order = $this->order($second);
        $member = $this->member($second);
        $role = Role::where('company_id', $second->company_id)->where('name', 'Buyer')->firstOrFail();
        $this->actingAs($first)->get('/en/orders/'.$order->id)->assertNotFound();
        $this->patch('/en/orders/'.$order->id, ['status' => 'approved'])->assertNotFound();
        $this->patch('/en/team/'.$member->id, ['role' => $role->id])->assertNotFound();
        $this->delete('/en/roles/'.$role->id)->assertNotFound();
        $this->get('/en/orders')->assertDontSee($order->number);
        $this->get('/en/team')->assertDontSee($second->email);
    }

    public function test_custom_roles_can_be_created_assigned_edited_and_deleted_when_unused(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->post('/en/roles', ['name' => 'Procurement Lead', 'permissions' => ['view dashboard', 'browse marketplace', 'approve orders']])->assertSessionHas('success');
        $role = Role::where('name', 'Procurement Lead')->firstOrFail();
        $this->assertSame($owner->company_id, $role->company_id);
        $this->post('/en/team', ['name' => 'Lead', 'email' => 'lead@example.test', 'password' => 'StrongPass123', 'role' => $role->id])->assertSessionHas('success');
        $lead = User::where('email', 'lead@example.test')->firstOrFail();
        $this->put('/en/roles/'.$role->id, ['name' => 'Purchasing Lead', 'permissions' => ['view dashboard', 'approve orders']])->assertSessionHas('success');
        $this->delete('/en/roles/'.$role->id)->assertSessionHas('error');
        $buyer = Role::where('company_id', $owner->company_id)->where('name', 'Buyer')->firstOrFail();
        $this->patch('/en/team/'.$lead->id, ['role' => $buyer->id])->assertSessionHas('success');
        $this->delete('/en/roles/'.$role->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_builtin_roles_owner_and_cross_company_role_assignment_are_protected(): void
    {
        $owner = $this->owner();
        $other = $this->owner('other@example.test');
        $member = $this->member($owner);
        $ownerRole = Role::where('company_id', $owner->company_id)->where('name', 'Owner')->firstOrFail();
        $foreign = Role::where('company_id', $other->company_id)->where('name', 'Buyer')->firstOrFail();
        $this->actingAs($owner)->delete('/en/roles/'.$ownerRole->id)->assertForbidden();
        $this->patch('/en/team/'.$owner->id, ['role' => $foreign->id])->assertForbidden();
        $this->patch('/en/team/'.$member->id, ['role' => $foreign->id])->assertSessionHasErrors('role');
        $this->patch('/en/team/'.$member->id, ['role' => $ownerRole->id])->assertSessionHasErrors('role');
    }

    public function test_password_reset_notification_and_token_change_password(): void
    {
        Notification::fake();
        $user = $this->owner();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'DifferentPass123', 'password_confirmation' => 'DifferentPass123'])->assertRedirect('/en/login');
        $this->assertTrue(Hash::check('DifferentPass123', $user->fresh()->password));
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'AnotherPass123', 'password_confirmation' => 'AnotherPass123'])->assertSessionHasErrors('email');
    }

    public function test_settings_password_and_company_details_require_correct_access(): void
    {
        $owner = $this->owner();
        $buyer = $this->member($owner);
        $this->actingAs($buyer)->patch('/en/settings', ['name' => 'Updated Member', 'email' => $buyer->email, 'company' => 'Unauthorized rename'])->assertSessionHas('success');
        $this->assertSame('Test Company', $owner->company->fresh()->name);
        $this->put('/en/settings/password', ['current_password' => 'wrong', 'password' => 'NewSecurePass123', 'password_confirmation' => 'NewSecurePass123'])->assertSessionHasErrors('current_password');
        $this->put('/en/settings/password', ['current_password' => 'SecurePass123', 'password' => 'NewSecurePass123', 'password_confirmation' => 'NewSecurePass123'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewSecurePass123', $buyer->fresh()->password));
    }

    public function test_unconfigured_billing_does_not_grant_access_or_fake_payment(): void
    {
        $owner = $this->owner();
        config(['subscriptions.secret' => null]);
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'growth'])->assertSessionHas('error');
        $this->assertNull($owner->company->fresh()->stripe_subscription_id);
    }
}
