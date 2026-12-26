<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\PricingPlan;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private string $temporary = '';

    private function createCustomer(): User
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $response = $this->actingAs($admin)->post('/en/users', [
            'name' => 'New Customer', 'email' => 'customer@example.test', 'password' => 'TypedByHand234', 'company' => 'Customer Company',
            'mobile' => '+966500001111', 'address' => 'Riyadh',
        ])->assertSessionHasNoErrors();
        $customer = User::where('email', 'customer@example.test')->firstOrFail();
        $this->temporary = $customer->temporary_password;
        $response->assertRedirect('/en/buyers/'.$customer->id);

        return $customer;
    }

    public function test_admin_opens_the_new_customer_page_and_sees_the_temporary_password_after_saving(): void
    {
        $customer = $this->createCustomer();
        $this->assertTrue($customer->password_change_required);
        // The password is generated on save; one sent with the form is ignored.
        $this->assertMatchesRegularExpression('/^[A-Z]{4}[a-z]{4}[2-9]{4}$/', $this->temporary);
        $this->assertTrue(Hash::check($this->temporary, $customer->password));
        $this->assertSame(['+966500001111', 'Riyadh'], [$customer->mobile, $customer->address]);
        $page = '/en/buyers/'.$customer->id;
        $this->get($page)->assertOk()->assertSee($this->temporary)->assertSee('New Customer is ready to sign in')
            ->assertSee('Customer created')->assertSee('/en/buyers/activity?buyer='.$customer->id, false);
        $this->get($page)->assertOk()->assertDontSee($this->temporary)->assertDontSee('is ready to sign in');

        foreach (['en' => 'New customer', 'ar' => 'عميل جديد'] as $locale => $title) {
            $this->get("/$locale/buyers/create")->assertOk()->assertSee($title)->assertSeeInOrder(['name="name"', 'name="company"', 'name="email"'], false)
                ->assertDontSee('name="password"', false);
        }
        $this->actingAs($customer->forceFill(['password_change_required' => false]))->get('/en/buyers/create')->assertForbidden();
    }

    public function test_customer_must_replace_the_temporary_password_before_using_the_app(): void
    {
        $customer = $this->createCustomer();
        $this->post('/logout');
        $this->post(route('login'), ['email' => $customer->email, 'password' => $this->temporary])->assertRedirect();
        $this->assertAuthenticatedAs($customer);

        foreach (['/en/dashboard', '/en/marketplace', '/en/settings', '/en/orders'] as $url) {
            $this->get($url)->assertRedirect('/en/change-password');
        }
        $this->getJson('/en/marketplace')->assertForbidden()->assertJsonPath('password_change_url', route('password.change'));
        $this->get('/en/change-password')->assertOk()->assertSee('Choose your own password');
        $this->get('/ar/change-password')->assertOk()->assertSee('اختر كلمة مرور خاصة بك');

        $change = fn (string $password, ?string $confirmation = null) => $this->put('/en/change-password', [
            'password' => $password, 'password_confirmation' => $confirmation ?? $password,
        ]);
        $change($this->temporary)->assertSessionHasErrors('password');
        $change('weakpass')->assertSessionHasErrors('password');
        $change('MyOwnPass567', 'Different567')->assertSessionHasErrors('password');
        $this->assertTrue($customer->fresh()->password_change_required);

        $change('MyOwnPass567')->assertRedirect('/en/dashboard')->assertSessionHasNoErrors();
        $this->assertFalse($customer->fresh()->password_change_required);
        $this->assertTrue(Hash::check('MyOwnPass567', $customer->fresh()->password));
        $this->get('/en/dashboard')->assertOk();
        $this->get('/en/change-password')->assertRedirect('/en/dashboard');
    }

    public function test_package_defaults_to_free_and_expiry_date_controls_access(): void
    {
        $company = $this->createCustomer()->company;
        $this->assertSame(PricingPlan::free()->code, $company->plan);
        $this->assertSame(now()->addDays(14)->toDateString(), $company->access_granted_until->toDateString());

        $data = ['name' => 'Paid', 'email' => 'paid@example.test', 'company' => 'Paid Company'];
        $this->post('/en/users', $data + ['expires_on' => now()->subDay()->toDateString()])->assertSessionHasErrors('expires_on');
        $this->post('/en/users', $data + ['package' => 'missing'])->assertSessionHasErrors('package');
        $until = now()->addMonths(3)->toDateString();
        $this->post('/en/users', $data + ['package' => 'enterprise', 'expires_on' => $until])->assertSessionHasNoErrors();
        $paid = User::where('email', 'paid@example.test')->firstOrFail()->company;
        $this->assertSame(['enterprise', $until], [$paid->plan, $paid->access_granted_until->toDateString()]);
        $this->assertTrue($paid->hasAccess());
        $this->travelTo(now()->addMonths(3)->addDay());
        $this->assertFalse($paid->fresh()->hasAccess());
        $this->travelBack();
        $this->get('/en/subscriptions/'.$paid->id.'/edit')->assertOk()->assertSee('Enterprise');

        // Staff who manage customers but not subscriptions cannot hand out packages or dates.
        $role = Role::create(['name' => 'Customer desk', 'guard_name' => 'web', 'company_id' => PlatformAccess::TEAM_ID]);
        $role->givePermissionTo('admin.access', 'admin.users');
        $staff = User::factory()->create();
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $staff->assignRole($role);
        setPermissionsTeamId($previous);
        $data['email'] = 'desk@example.test';
        $this->actingAs($staff)->get('/en/buyers/create')->assertOk()->assertDontSee('name="package"', false)->assertDontSee('name="expires_on"', false);
        $this->post('/en/users', $data + ['package' => 'enterprise'])->assertForbidden();
        $this->post('/en/users', $data + ['expires_on' => $until])->assertForbidden();
        $this->post('/en/users', $data)->assertSessionHasNoErrors();
        $this->assertSame(PricingPlan::free()->code, User::where('email', 'desk@example.test')->firstOrFail()->company->plan);
        $this->get('/en/buyers/activity')->assertOk()->assertSee('Customer created')->assertDontSee('Expiry date:');
    }

    public function test_activity_log_tracks_customers_without_recording_passwords(): void
    {
        $customer = $this->createCustomer();
        $admin = auth()->user();
        $this->actingAs($customer)->put('/en/change-password', ['password' => 'MyOwnPass567', 'password_confirmation' => 'MyOwnPass567']);
        $this->get('/en/buyers/activity')->assertForbidden();
        $this->actingAs($admin)->put('/en/buyers/'.$customer->id.'/details', ['name' => 'Renamed Customer', 'email' => $customer->email]);

        foreach (['/en/buyers/activity', '/en/buyers/activity?buyer='.$customer->id, '/en/buyers/activity?q=Customer+Company'] as $url) {
            $this->get($url)->assertOk()->assertSee('Customer created')->assertSee('Temporary password replaced')
                ->assertSee($admin->name)->assertSee('New Customer → Renamed Customer')->assertSee('Expiry date:')
                ->assertDontSee($this->temporary)->assertDontSee('MyOwnPass567');
        }
        $this->get('/en/buyers/activity?type=password')->assertOk()->assertViewHas('entries', fn ($entries) => $entries->total() === 1);
        $this->get('/en/buyers/activity?q=nobody')->assertOk()->assertSee('No activity matches.');
        $this->get('/ar/buyers/activity')->assertOk()->assertSee('سجل نشاط العملاء');
        $log = AdminAction::all()->toJson();
        $this->assertStringNotContainsString($this->temporary, $log);
        $this->assertStringNotContainsString('MyOwnPass567', $log);

        $member = $customer->company->users()->create(['name' => 'Gone', 'email' => 'gone@example.test', 'password' => $this->temporary]);
        $this->deleteJson('/en/buyers/selection', ['ids' => [$member->id]])->assertNoContent();
        $this->get('/en/buyers/activity?type=deleted&q=gone')->assertOk()->assertSee('gone@example.test');
    }

    public function test_staff_reset_a_password_and_edit_details_from_the_customer_page(): void
    {
        $customer = $this->createCustomer();
        $admin = auth()->user();
        $first = $this->temporary;
        $page = '/en/buyers/'.$customer->id;
        $reveal = $page.'/temporary-password';
        $this->assertStringNotContainsString($first, (string) DB::table('users')->where('id', $customer->id)->value('temporary_password'));
        $this->assertArrayNotHasKey('temporary_password', $customer->toArray());
        $this->get($page);
        $this->get($page)->assertDontSee($first)->assertSee('data-has-password', false);
        $this->postJson($reveal)->assertOk()->assertExactJson(['password' => $first]);
        $this->actingAs($customer)->put('/en/change-password', ['password' => 'MyOwnPass567', 'password_confirmation' => 'MyOwnPass567'])->assertSessionHasNoErrors();
        $this->assertNull($customer->fresh()->temporary_password);
        $this->actingAs($admin)->get($page)->assertDontSee('data-has-password', false);
        $this->postJson($reveal)->assertNotFound();
        DB::table('sessions')->insert(['id' => 'customer-session', 'user_id' => $customer->id, 'payload' => '', 'last_activity' => time()]);
        $this->get($page)->assertSee('customer-reset-password')->assertSee('customer-manage');

        // Reset answers in place with the new password, so the page does not reload.
        $this->temporary = $this->postJson($page.'/reset-password')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('password');
        $customer->refresh();
        $this->assertSame($customer->temporary_password, $this->temporary);
        $this->assertNotSame($first, $this->temporary);
        $this->assertTrue($customer->password_change_required);
        $this->assertTrue(Hash::check($this->temporary, $customer->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'customer-session']);
        $this->get($page)->assertOk()->assertSee('data-has-password', false)->assertSee('Password reset by staff')->assertDontSee($this->temporary);
        $this->postJson($reveal)->assertOk()->assertExactJson(['password' => $this->temporary]);
        $this->get('/en/buyers/activity?type=password')->assertOk()->assertSee('Password reset by staff')->assertSee('Temporary password viewed')->assertSee($admin->name)->assertDontSee($this->temporary);
        $this->assertStringNotContainsString($this->temporary, AdminAction::all()->toJson());

        $this->putJson($page.'/details', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->from($page)->put($page.'/details', ['name' => ''])->assertRedirect($page)->assertSessionHasErrors('name');
        $this->put($page.'/details', ['name' => 'Edited Name', 'company' => 'Edited Company', 'email' => 'edited@example.test'])->assertRedirect($page)->assertSessionHas('success');
        $edited = $customer->fresh();
        // The email is fixed: one sent anyway is ignored.
        $this->assertSame(['Edited Name', 'customer@example.test', 'Edited Company'], [$edited->name, $edited->email, $edited->company->name]);
        $this->get('/en/buyers/activity?type=updated')->assertSee('Customer Company → Edited Company')->assertDontSee('edited@example.test');

        // Saving without a real change is not logged, whatever line breaks or blanks the browser sends.
        $customer->refresh()->update(['mobile' => '', 'address' => "Street 1\nRiyadh"]);
        $edits = fn () => AdminAction::where('action', 'user.updated')->latest('id')->get();
        $this->assertCount(1, $edits());
        $same = ['name' => 'Edited Name', 'company' => 'Edited Company', 'mobile' => '', 'address' => "Street 1\r\nRiyadh"];
        $this->put($page.'/details', $same)->assertSessionHas('success', 'No changes to save.');
        $this->assertCount(1, $edits());
        $this->put($page.'/details', ['mobile' => '+966500009999'] + $same)->assertSessionHas('success', 'Buyer updated.');
        $this->assertCount(2, $edits());
        $this->assertSame(['mobile' => '+966500009999'], $edits()->first()->changes['after']);

        // Accounts created before the password was kept.
        DB::table('users')->where('id', $customer->id)->update(['temporary_password' => null]);
        $this->get($page)->assertSee('customer-reset-password')->assertDontSee('data-has-password', false);

        $customer->refresh()->forceFill(['password_change_required' => false])->save();
        $this->assertNull($customer->fresh()->temporary_password);
        $this->actingAs($customer)->post($page.'/reset-password')->assertForbidden();
        $this->postJson($reveal)->assertForbidden();
        // Accounts with platform access are not managed from here.
        $previous = getPermissionsTeamId();
        setPermissionsTeamId(PlatformAccess::TEAM_ID);
        $customer->givePermissionTo('admin.access');
        setPermissionsTeamId($previous);
        $this->actingAs($admin)->post($page.'/reset-password')->assertForbidden();
        $this->postJson($reveal)->assertForbidden();
        $this->get($page)->assertOk()->assertDontSee('customer-reset-password')->assertDontSee('customer-manage');
    }

    public function test_resetting_by_email_also_replaces_the_temporary_password(): void
    {
        $customer = $this->createCustomer();
        $this->post('/logout');
        $this->post(route('password.update'), [
            'token' => Password::createToken($customer), 'email' => $customer->email,
            'password' => 'MyOwnPass567', 'password_confirmation' => 'MyOwnPass567',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($customer->fresh()->password_change_required);
        $this->assertNull($customer->fresh()->temporary_password);
        $this->assertDatabaseHas('admin_actions', ['action' => 'user.password_changed', 'subject_id' => $customer->id, 'actor_id' => null]);
    }
}
