<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\PaymentManager;
use App\Services\Payments\GeideaPayment;
use App\Services\Payments\NoonPayment;
use App\Services\Payments\TapPayment;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        setPermissionsTeamId(null);
        Http::preventStrayRequests();
        config(['services.payment.tap.secret_key' => 'tap-test', 'services.payment.noon.business_id' => 'biz',
            'services.payment.noon.app_id' => 'app', 'services.payment.noon.app_key' => 'key',
            'services.payment.geidea.public_key' => 'pub', 'services.payment.geidea.api_password' => 'pass']);
    }

    private function owner(string $email = 'owner@example.test'): User
    {
        $user = app(WorkspaceService::class)->create(['name' => 'Test Owner', 'company' => 'Test Company', 'email' => $email, 'password' => 'SecurePass123']);
        setPermissionsTeamId(null);

        return $user;
    }

    private function useMethod(string $code): void
    {
        PaymentMethod::where('code', $code)->sole()->makeDefault();
    }

    /** Fakes one gateway. $state holds the result it reports and optional overrides. */
    private function fakeGateway(object $state): void
    {
        Http::fake(function (Request $request) use ($state) {
            $payment = PaymentTransaction::latest('id')->first();
            $amount = $state->amount ?? $payment->amount / 100;
            if ($request->method() === 'POST') {
                $state->sent = $request;

                return match (parse_url($request->url(), PHP_URL_HOST)) {
                    'api.tap.company' => Http::response(['id' => 'chg_1', 'status' => 'INITIATED', 'transaction' => ['url' => 'https://checkout.payments.tap.company/?token=1']]),
                    'api.sa.noonpayments.com' => Http::response(['resultCode' => 0, 'result' => ['order' => ['id' => 123456789012, 'status' => 'INITIATED'], 'checkoutData' => ['postUrl' => 'https://pay.sa.noonpayments.com/1']]]),
                    'api.ksamerchant.geidea.net' => Http::response(['responseCode' => '000', 'detailedResponseCode' => '000', 'session' => ['id' => 'sess-1']]),
                };
            }

            return match (parse_url($request->url(), PHP_URL_HOST)) {
                'api.tap.company' => Http::response(['id' => 'chg_1', 'status' => $state->result, 'amount' => $amount, 'currency' => 'SAR', 'reference' => ['transaction' => $payment->reference]]),
                'api.sa.noonpayments.com' => Http::response(['resultCode' => 0, 'result' => ['order' => ['id' => 123456789012, 'status' => $state->result, 'amount' => $amount, 'currency' => 'SAR', 'reference' => $payment->reference]]]),
                'api.ksamerchant.geidea.net' => Http::response(['orders' => [['status' => $state->result, 'detailedStatus' => $state->result === 'Success' ? 'Paid' : 'OrderFailed',
                    'amount' => $amount, 'currency' => 'SAR', 'merchantReferenceId' => $payment->reference]]]),
            };
        });
    }

    public static function gateways(): array
    {
        return [
            'tap' => ['tap', 'https://checkout.payments.tap.company/?token=1', 'CAPTURED', 'DECLINED', 'INITIATED'],
            'noon' => ['noon', 'https://pay.sa.noonpayments.com/1', 'CAPTURED', 'FAILED', 'PENDING'],
            'geidea' => ['geidea', 'https://www.ksamerchant.geidea.net/hpp/checkout/?sess-1', 'Success', 'Failed', 'InProgress'],
        ];
    }

    #[DataProvider('gateways')]
    public function test_default_gateway_takes_the_payment_and_only_its_own_answer_activates_the_plan(string $code, string $page, string $paid, string $failed, string $pending): void
    {
        $this->freezeSecond();
        $this->useMethod($code);
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $this->fakeGateway($state = (object) ['result' => $pending]);

        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'starter'])->assertRedirect($page);
        $payment = PaymentTransaction::sole();
        $this->assertSame([$code, 17135, 2235, 'pending'], [$payment->payment_method, $payment->amount, $payment->vat, $payment->status]);
        $this->assertEquals(171.35, $code === 'noon' ? $state->sent['order']['amount'] : $state->sent['amount']);

        // Forged results in the request are ignored; the gateway still says pending.
        $this->post($payment->callbackUrl(true), ['status' => $paid])->assertStatus(503);
        $this->assertFalse($owner->company->fresh()->hasAccess());

        $state->result = $failed;
        $this->get($payment->callbackUrl())->assertRedirect('/en/subscription?payment='.$payment->reference);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->actingAs($owner)->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertSee('The payment was not completed.');

        // A retry on the gateway's page can still succeed, and repeated callbacks add one month only.
        $state->result = $paid;
        $this->post($payment->callbackUrl(true))->assertOk()->assertJson(['status' => 'paid']);
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->get($payment->callbackUrl())->assertRedirect();
        $company = $owner->company->fresh();
        $this->assertSame(['starter', 'active'], [$company->plan, $company->subscription_status]);
        $this->assertTrue($company->hasAccess());
        $this->assertTrue($company->subscription_ends_at->equalTo(now()->addMonthNoOverflow()));
        $this->actingAs($owner)->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertSee('Payment received.');
    }

    #[DataProvider('gateways')]
    public function test_wrong_amount_or_token_never_activates_a_plan(string $code, string $page, string $paid): void
    {
        $this->useMethod($code);
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $this->fakeGateway((object) ['result' => $paid, 'amount' => 1.00]);
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'starter'])->assertRedirect($page);
        $payment = PaymentTransaction::sole();
        $this->post($payment->callbackUrl(true))->assertStatus(503);
        $this->post(str_replace($payment->callback_token, str_repeat('a', 64), $payment->callbackUrl(true)))->assertNotFound();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertFalse($owner->company->fresh()->hasAccess());
    }

    public function test_gateway_requests_are_signed_as_documented(): void
    {
        $owner = $this->owner();
        $this->fakeGateway($state = (object) ['result' => 'x']);
        $this->useMethod('noon');
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'starter']);
        $this->assertSame('Key '.base64_encode('biz.app:key'), $state->sent->header('Authorization')[0]);
        $this->assertSame(['INITIATE', 'SALE'], [$state->sent['apiOperation'], $state->sent['configuration']['paymentAction']]);

        $this->useMethod('geidea');
        $this->post('/en/subscription/checkout', ['plan' => 'starter']);
        $sent = $state->sent;
        $this->assertSame(base64_encode(hash_hmac('sha256', 'pub171.35SAR'.$sent['merchantReferenceId'].$sent['timestamp'], 'pass', true)), $sent['signature']);
        $this->assertSame('Basic '.base64_encode('pub:pass'), $sent->header('Authorization')[0]);
    }

    public function test_started_payments_finish_on_their_own_gateway_after_the_default_changes(): void
    {
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $this->fakeGateway((object) ['result' => 'CAPTURED']);
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'starter']);
        $this->useMethod('geidea');
        $this->travel(6)->minutes();
        $this->artisan('payments:reconcile')->expectsOutput('1 pending payments checked.')->assertSuccessful();
        $this->assertSame(['tap', 'paid'], [PaymentTransaction::sole()->payment_method, PaymentTransaction::sole()->status]);
        $this->artisan('payments:reconcile')->expectsOutput('0 pending payments checked.');
    }

    public function test_free_days_are_kept_same_plan_extends_and_cheaper_plan_is_refused(): void
    {
        $this->freezeSecond();
        $owner = $this->owner();
        $trialEnd = $owner->company->trial_ends_at;
        $this->fakeGateway((object) ['result' => 'CAPTURED']);
        foreach ([1, 2] as $months) {
            $this->actingAs($owner->fresh())->post('/en/subscription/checkout', ['plan' => 'growth'])->assertRedirect();
            $this->post(PaymentTransaction::latest('id')->first()->callbackUrl(true))->assertOk();
            $this->assertTrue($owner->company->fresh()->subscription_ends_at->isSameDay($trialEnd->copy()->addMonthsNoOverflow($months)));
        }
        $this->actingAs($owner->fresh())->post('/en/subscription/checkout', ['plan' => 'starter'])->assertSessionHas('error');
        $this->assertDatabaseCount('payment_transactions', 2);
    }

    public function test_refused_or_unreachable_gateway_shows_an_error(): void
    {
        $owner = $this->owner();
        Http::fakeSequence()->push(['errors' => [['code' => '1']]], 400)->push([], 500);
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'starter'])->assertSessionHas('error');
        $this->assertSame('failed', PaymentTransaction::latest('id')->first()->status);
        $this->post('/en/subscription/checkout', ['plan' => 'starter'])->assertSessionHas('error');
        $this->assertSame('pending', PaymentTransaction::latest('id')->first()->status);
    }

    public function test_gateway_that_never_answers_shows_an_error(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out'));
        $this->actingAs($this->owner())->from('/en/subscription')->followingRedirects()
            ->post('/en/subscription/checkout', ['plan' => 'starter'])->assertOk()->assertSee(__('payments.unavailable'));
    }

    public function test_payment_result_is_only_shown_to_its_own_company(): void
    {
        $this->fakeGateway((object) ['result' => 'CAPTURED']);
        $this->actingAs($this->owner())->post('/en/subscription/checkout', ['plan' => 'starter']);
        $payment = PaymentTransaction::sole();
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->actingAs($this->owner('other@example.test'))->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertDontSee('Payment received.');
    }

    public function test_manager_resolves_each_method_and_ignores_a_default_without_keys(): void
    {
        $manager = app(PaymentManager::class);
        $this->assertInstanceOf(TapPayment::class, $manager->driver('tap'));
        $this->assertInstanceOf(NoonPayment::class, $manager->driver('noon'));
        $this->assertInstanceOf(GeideaPayment::class, $manager->driver('geidea'));
        $this->assertSame('tap', $manager->defaultMethod());
        config(['services.payment.tap.secret_key' => null]);
        $this->assertNull($manager->defaultMethod());
    }

    public function test_buyers_and_owners_can_pay_and_other_roles_cannot(): void
    {
        $owner = $this->owner();
        $this->fakeGateway((object) ['result' => 'CAPTURED']);
        foreach (['Owner' => true, 'Buyer' => true, 'Manager' => false, 'Viewer' => false] as $role => $canPay) {
            setPermissionsTeamId($owner->company_id);
            $user = $owner->company->users()->create(['name' => $role, 'email' => $role.'@example.test', 'password' => 'SecurePass123']);
            $user->assignRole($role);
            setPermissionsTeamId(null);
            $page = $this->actingAs($user)->get('/en/subscription')->assertOk();
            $canPay ? $page->assertSee('Choose Growth') : $page->assertDontSee('Choose Growth')->assertSee('Ask your workspace owner');
            $response = $this->post('/en/subscription/checkout', ['plan' => 'growth']);
            $canPay ? $response->assertRedirect('https://checkout.payments.tap.company/?token=1') : $response->assertForbidden();
        }
    }

    public function test_migration_lets_existing_buyers_pay_and_can_be_undone(): void
    {
        $company = $this->owner()->company_id;
        $can = fn () => \Spatie\Permission\Models\Role::where('company_id', $company)->where('name', 'Buyer')->sole()->permissions()->where('name', 'manage subscription')->exists();
        $migration = require database_path('migrations/2026_12_28_000001_let_buyers_pay_for_plans.php');
        $migration->down();
        $this->assertFalse($can());
        $migration->up();
        $migration->up();
        $this->assertTrue($can());
    }

    public function test_any_gateway_can_be_chosen_before_keys_are_added(): void
    {
        $admin = User::create(['name' => 'Platform Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($admin);
        config(['services.payment.tap.secret_key' => null, 'services.payment.noon.app_key' => null, 'services.payment.geidea.public_key' => null]);
        $url = '/en/settings/payment-methods';
        $page = $this->actingAs($admin)->get($url)->assertOk()->assertSeeInOrder(['Tap', 'Noon Payments', 'Geidea']);
        $this->assertDoesNotMatchRegularExpression('/<input type="radio"[^>]*disabled/', $page->getContent());
        foreach (['geidea', 'noon'] as $code) {
            $this->put($url, ['default' => $code])->assertSessionHasNoErrors();
            $this->assertSame($code, PaymentMethod::defaultCode());
        }
        $this->assertNull(app(PaymentManager::class)->defaultMethod());
    }

    public function test_admin_switches_the_default_and_others_cannot(): void
    {
        $admin = User::create(['name' => 'Platform Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($admin);
        config(['services.payment.geidea.public_key' => null]);
        $url = '/en/settings/payment-methods';
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Noon Payments')->assertSee('Keys missing');
        $this->get('/ar/settings/payment-methods')->assertOk()->assertSee('طرق الدفع');
        $this->put($url, ['default' => 'noon'])->assertSessionHasNoErrors();
        $this->assertSame(['noon'], PaymentMethod::where('is_default', true)->pluck('code')->all());
        $this->put($url, ['default' => 'geidea'])->assertSessionHasErrors('default');
        $this->put($url, ['default' => 'cash'])->assertSessionHasErrors('default');
        $this->assertSame('noon', PaymentMethod::defaultCode());
        $this->assertDatabaseHas('admin_actions', ['action' => 'payment_method.default_changed', 'actor_id' => $admin->id]);
        $this->actingAs($this->owner())->put($url, ['default' => 'tap'])->assertForbidden();
    }

    public function test_checkout_page_shows_the_total_and_only_ways_to_pay_that_work(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/en/subscription/checkout/growth')->assertOk()
            ->assertSeeInOrder(['Payment summary', 'VAT (15%)', 'Total to pay'])->assertSee('401.35')
            ->assertSee('data-busy-label="Opening payment page…"', false)->assertSee('Coming soon')->assertDontSee('name="phone"', false);
        $this->get('/ar/subscription/checkout/growth')->assertOk()->assertSee('ملخص الدفع')->assertDontSee('payments.');
        $this->get('/ar/subscription')->assertOk()->assertDontSee('payments.');
        $this->get('/en/subscription/checkout/unknown')->assertNotFound();

        Http::fake();
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'tabby', 'phone' => '0500000001'])->assertSessionHas('error');
        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_installments_go_to_tap_with_the_mobile_number_once_turned_on(): void
    {
        $owner = $this->owner();
        PaymentMethod::where('code', 'tap')->sole()->update(['tabby' => true, 'tamara' => true]);
        $this->fakeGateway($state = (object) ['result' => 'CAPTURED']);
        $this->actingAs($owner)->get('/en/subscription/checkout/growth')->assertSee('name="phone"', false);
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'tamara', 'phone' => '12345'])->assertSessionHasErrors('phone');
        foreach (['tabby' => 'src_tabby.installement', 'tamara' => 'src_tamara', 'card' => 'src_all'] as $method => $source) {
            $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => $method, 'phone' => '+966 50 000 0001'])->assertRedirect('https://checkout.payments.tap.company/?token=1');
            $this->assertSame($source, $state->sent['source']['id']);
            $this->assertSame($method === 'card' ? null : ['country_code' => '966', 'number' => '500000001'], $state->sent['customer']['phone'] ?? null);
        }
        // Another gateway cannot open installments, even when its row says so.
        PaymentMethod::where('code', 'noon')->sole()->update(['tabby' => true]);
        $this->useMethod('noon');
        $this->assertSame(['card' => true, 'tabby' => false, 'tamara' => false], app(PaymentManager::class)->options());
    }

    public function test_wallet_pays_once_and_never_goes_below_zero(): void
    {
        $this->freezeSecond();
        Http::fake();
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $wallet = app(\App\Services\Wallet::class);
        $wallet->change($owner->company_id, 17134, (string) Str::uuid(), null, 'Opening credit');
        $pay = ['plan' => 'starter', 'method' => 'wallet', 'reference' => (string) Str::uuid()];
        $this->actingAs($owner)->post('/en/subscription/checkout', $pay)->assertSessionHas('error');
        $this->assertDatabaseCount('payment_transactions', 0);

        $wallet->change($owner->company_id, 17136, (string) Str::uuid(), null, 'More credit');
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $company = $owner->company->fresh();
        $this->assertSame([17135, 'starter', 'active'], [$company->wallet_balance, $company->plan, $company->subscription_status]);
        $this->assertTrue($company->subscription_ends_at->equalTo(now()->addMonthNoOverflow()));
        $this->assertSame(['wallet', 'paid'], [PaymentTransaction::sole()->payment_method, PaymentTransaction::sole()->status]);
        $this->assertSame($company->wallet_balance, (int) $company->walletEntries()->sum('amount'));
        $this->get('/en/subscription?payment='.$pay['reference'])->assertOk()->assertSee('Payment received.')->assertSee('Starter plan');

        $this->assertNull($wallet->change($owner->company_id, -17136, (string) Str::uuid(), null));
        $this->post('/en/subscription/checkout', ['plan' => 'starter', 'method' => 'wallet'])->assertSessionHasErrors('reference');
        Http::assertNothingSent();
    }

    public function test_admin_changes_a_wallet_once_per_form_and_others_cannot(): void
    {
        $company = $this->owner()->company;
        $url = route('admin.subscriptions.wallet', ['siteLocale' => 'en', 'company' => $company]);
        $form = ['wallet_reference' => (string) Str::uuid(), 'wallet_direction' => 'add', 'wallet_amount' => '500.25', 'wallet_note' => 'Bank transfer'];
        $this->actingAs($company->users()->first())->post($url, $form)->assertForbidden();
        $admin = User::create(['name' => 'Platform Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin);
        $this->post($url, $form)->assertSessionHasNoErrors();
        $this->post($url, $form);
        $this->assertSame(50025, $company->fresh()->wallet_balance);
        $this->assertDatabaseCount('wallet_entries', 1);
        $remove = ['wallet_reference' => (string) Str::uuid(), 'wallet_direction' => 'remove', 'wallet_amount' => '600'] + $form;
        $this->post($url, $remove)->assertSessionHasErrorsIn('wallet', 'wallet_amount');
        $this->get(route('admin.subscriptions.edit', ['siteLocale' => 'en', 'company' => $company]))->assertOk()->assertSee('500.25')->assertSee('Bank transfer');
    }

    #[DataProvider('gateways')]
    public function test_recharge_reaches_the_wallet_once_and_only_after_the_gateway_confirms(string $code, string $page, string $paid, string $failed, string $pending): void
    {
        $this->useMethod($code);
        $owner = $this->owner();
        $this->fakeGateway($state = (object) ['result' => $pending]);
        $this->actingAs($owner)->get('/en/subscription/checkout/growth')->assertSee('401.35 SAR more is needed')->assertSee('Recharge wallet')->assertSee('value="401.35"', false);
        $this->post('/en/subscription/wallet', ['amount' => '401.35', 'plan' => 'growth'])->assertRedirect($page);
        $payment = PaymentTransaction::sole();
        $this->assertSame(['wallet', 'growth', 40135, 0], [$payment->purpose, $payment->plan, $payment->amount, $payment->vat]);

        $this->post($payment->callbackUrl(true), ['status' => $paid])->assertStatus(503);
        $state->result = $failed;
        $this->get($payment->callbackUrl())->assertRedirect('/en/subscription/checkout/growth?payment='.$payment->reference);
        $this->assertSame(0, $owner->company->fresh()->wallet_balance);
        $state->result = $paid;
        $state->amount = 1.00;
        $this->post($payment->callbackUrl(true));
        $this->assertSame(0, $owner->company->fresh()->wallet_balance);

        $state->amount = null;
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->get($payment->callbackUrl());
        $this->travel(6)->minutes();
        $this->artisan('payments:reconcile');
        $company = $owner->company->fresh();
        $this->assertSame([40135, 1], [$company->wallet_balance, $company->walletEntries()->count()]);
        $this->assertNotSame('active', $company->subscription_status);

        $this->actingAs($owner->fresh())->get('/en/subscription/checkout/growth?payment='.$payment->reference)->assertOk()
            ->assertSee('The money is in your wallet.')->assertDontSee('more is needed')->assertSeeInOrder(['value="wallet"', 'checked', 'value="card"'], false);
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'wallet', 'reference' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame([0, 'growth', 'active'], [$company->fresh()->wallet_balance, $company->fresh()->plan, $company->fresh()->subscription_status]);
        $this->get('/ar/subscription')->assertOk()->assertSee('شحن المحفظة')->assertDontSee('payments.');
    }

    public function test_recharge_from_the_subscription_page_returns_there(): void
    {
        $this->useMethod('tap');
        $owner = $this->owner();
        $this->fakeGateway((object) ['result' => 'CAPTURED']);
        $this->actingAs($owner)->post('/en/subscription/wallet', ['amount' => '100'])->assertRedirect();
        $payment = PaymentTransaction::sole();
        $this->assertNull($payment->plan);
        $this->get($payment->callbackUrl())->assertRedirect('/en/subscription?payment='.$payment->reference);
        $this->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertSee('The money is in your wallet.')->assertSee('Wallet recharge');
        $this->assertSame(10000, $owner->company->fresh()->wallet_balance);
    }

    public function test_recharge_checks_the_amount_the_role_and_the_gateway(): void
    {
        Http::fake();
        $owner = $this->owner();
        $this->actingAs($owner);
        foreach (['9.99', '10000.01', '-50', '20.001', 'abc', ''] as $amount) {
            $this->app['cache']->flush();
            $this->post('/en/subscription/wallet', ['amount' => $amount])->assertSessionHasErrorsIn('recharge', 'amount');
        }
        $this->app['cache']->flush();
        config(['services.payment.tap.secret_key' => null]);
        $this->get('/en/subscription')->assertOk()->assertDontSee('Recharge wallet');
        $this->post('/en/subscription/wallet', ['amount' => '50'])->assertSessionHas('error');
        setPermissionsTeamId($owner->company_id);
        $viewer = $owner->company->users()->create(['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => 'SecurePass123']);
        $viewer->assignRole('Viewer');
        setPermissionsTeamId(null);
        $this->actingAs($viewer)->post('/en/subscription/wallet', ['amount' => '50'])->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_transactions', 0);
    }
}
