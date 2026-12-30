<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\DiscountCode;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PricingPlan;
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
use Illuminate\Testing\TestView;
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
        PricingPlan::where('code', 'growth')->sole()->update(['price' => 349, 'price_from' => false]);
        PricingPlan::where('code', 'growth')->sole()->replicate(['recommendation_slot'])->fill(['code' => 'starter', 'name_en' => 'Starter', 'name_ar' => 'البداية', 'price' => 149, 'featured' => false, 'position' => 5])->save();
        config(['services.payment.tap.secret_key' => 'tap-test', 'services.payment.noon.base_url' => 'https://api.sa.noonpayments.com', 'services.payment.noon.business' => 'biz', 'services.payment.noon.application' => 'app', 'services.payment.noon.auth_key' => 'key',
            'services.payment.geidea.public_key' => 'pub', 'services.payment.geidea.api_password' => 'pass']);
    }

    private function owner(string $email = 'owner@example.test'): User
    {
        $user = app(WorkspaceService::class)->create(['name' => 'Test Owner', 'company' => 'Test Company', 'email' => $email, 'password' => 'SecurePass123']);
        setPermissionsTeamId(null);

        return $user;
    }

    /** What the invoice PDF is made from, since the text inside a PDF is encoded. */
    private function invoiceText(Invoice $invoice, string $locale = 'en'): TestView
    {
        app()->setLocale($locale);

        return $this->view('dashboard.invoice', ['invoice' => $invoice, 'seller' => $invoice->seller()]);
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
        $this->assertSame([$code, 14900, 1943, 'pending'], [$payment->payment_method, $payment->amount, $payment->vat, $payment->status]);
        $this->assertEquals(149.00, $code === 'noon' ? $state->sent['order']['amount'] : $state->sent['amount']);

        // Forged results in the request are ignored; the gateway still says pending.
        $this->post($payment->callbackUrl(true), ['status' => $paid])->assertStatus(503);
        $this->assertFalse($owner->company->fresh()->hasAccess());

        $state->result = $failed;
        $this->get($payment->callbackUrl())->assertRedirect('/en/subscription?payment='.$payment->reference);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->actingAs($owner)->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertSee('The payment was not completed.');

        // A retry on the gateway's page can still succeed, and repeated callbacks add one year only.
        $state->result = $paid;
        $this->post($payment->callbackUrl(true))->assertOk()->assertJson(['status' => 'paid']);
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->get($payment->callbackUrl())->assertRedirect();
        $company = $owner->company->fresh();
        $this->assertSame(['starter', 'active'], [$company->plan, $company->subscription_status]);
        $this->assertTrue($company->hasAccess());
        $this->assertTrue($company->subscription_ends_at->equalTo(now()->addYearNoOverflow()));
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
        $this->assertSame(base64_encode(hash_hmac('sha256', 'pub149.00SAR'.$sent['merchantReferenceId'].$sent['timestamp'], 'pass', true)), $sent['signature']);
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
        foreach ([1, 2] as $years) {
            $this->actingAs($owner->fresh())->post('/en/subscription/checkout', ['plan' => 'growth'])->assertRedirect();
            $this->post(PaymentTransaction::latest('id')->first()->callbackUrl(true))->assertOk();
            $this->assertTrue($owner->company->fresh()->subscription_ends_at->isSameDay($trialEnd->copy()->addYearsNoOverflow($years)));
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
        config(['services.payment.tap.secret_key' => null, 'services.payment.noon.auth_key' => null, 'services.payment.geidea.public_key' => null]);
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
            ->assertSeeInOrder(['Payment summary', 'Subtotal', '303.48', 'Discount', '0.00', 'VAT (15%)', '45.52', 'Total to pay', '349.00'])->assertSee('349.00')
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
        PaymentMethod::where('code', 'geidea')->sole()->update(['tabby' => true]);
        $this->useMethod('geidea');
        $this->assertSame(['card' => true, 'tabby' => false, 'tamara' => false], app(PaymentManager::class)->options());
    }

    public function test_noon_opens_tabby_with_the_buyer_details_or_says_why_tabby_refused(): void
    {
        $owner = $this->owner();
        PaymentMethod::where('code', 'noon')->sole()->update(['tabby' => true, 'tamara' => true]);
        $this->useMethod('noon');
        $this->assertSame(['card' => true, 'tabby' => true, 'tamara' => false], app(PaymentManager::class)->options());
        $option = ['type' => 'Tabby', 'error' => "Products not available (Rejection Reason = 'order_amount_too_high')"];
        $sent = [];
        Http::fake(function (Request $request) use (&$option, &$sent) {
            $sent[$request['apiOperation']] = $request->data();

            return Http::response(['resultCode' => 0, 'result' => $request['apiOperation'] === 'CHECK_BNPL_OPTIONS' ? ['paymentOptions' => [$option]]
                : ['order' => ['id' => 55], 'checkoutData' => ['postUrl' => 'https://pay.sa.noonpayments.com/1'], 'paymentData' => ['data' => ['redirectUrl' => 'https://checkout.tabby.sa/?sessionId=1']]]]);
        });
        $this->actingAs($owner)->get('/en/subscription/checkout/growth')->assertOk()->assertSee('name="postal_code"', false);
        $form = ['plan' => 'growth', 'method' => 'tabby', 'phone' => '0500000001'];
        $this->post('/en/subscription/checkout', $form)->assertSessionHasErrors(['street', 'city', 'postal_code']);
        $this->assertSame([], $sent);

        $form += ['street' => 'King Fahd Road', 'city' => 'الرياض', 'postal_code' => '12211'];
        $this->post('/en/subscription/checkout', $form)->assertSessionHas('error', __('payments.tabby_too_high'));
        $this->assertSame(['CHECK_BNPL_OPTIONS'], array_keys($sent));
        $this->assertSame('failed', PaymentTransaction::sole()->status);

        $option = ['type' => 'Tabby', 'data' => ['products' => [['type' => 'installments', 'isAvailable' => true]]]];
        $this->post('/en/subscription/checkout', $form)->assertRedirect('https://checkout.tabby.sa/?sessionId=1');
        $order = $sent['INITIATE'];
        $this->assertSame(['type' => 'TABBY', 'data' => ['productType' => 'INSTALLMENTS']], $order['paymentData']);
        $this->assertEquals($order['order']['amount'], $order['order']['items'][0]['unitPrice']);
        $this->assertSame(['street' => 'King Fahd Road', 'city' => 'الرياض', 'country' => 'SA', 'postalCode' => '12211'], $order['billing']['address']);
        $this->assertSame(['firstName' => 'Test', 'lastName' => 'Owner', 'phone' => '+966 500000001', 'mobilePhone' => '+966 500000001', 'email' => $owner->email], $order['billing']['contact']);
        $this->assertSame(0, $order['customer']['loyaltyLevel']);
        $this->assertSame('NEW', $order['customer']['orderHistory'][0]['status']);
        $this->assertSame('55', PaymentTransaction::latest('id')->first()->gateway_reference);
    }

    public function test_noon_collects_an_approved_tabby_payment_before_the_plan_is_extended(): void
    {
        $owner = $this->owner();
        $this->useMethod('noon');
        $payment = PaymentTransaction::create(['reference' => (string) Str::uuid(), 'callback_token' => Str::random(64), 'company_id' => $owner->company_id, 'user_id' => $owner->id,
            'payment_method' => 'noon', 'option' => 'tabby', 'purpose' => 'subscription', 'plan' => 'growth', 'amount' => 34900, 'vat' => 4552, 'currency' => 'SAR',
            'status' => 'pending', 'locale' => 'en', 'gateway_reference' => '55', 'redirect_url' => 'https://checkout.tabby.sa/?sessionId=1']);
        [$status, $works, $captures] = ['AUTHORIZED', false, []];
        Http::fake(function (Request $request) use ($payment, &$status, &$works, &$captures) {
            if ($request->method() === 'POST') {
                $captures[] = $request->data();
                $status = $works ? 'CAPTURED' : $status;

                return Http::response(['resultCode' => $works ? 0 : 19000, 'message' => 'x']);
            }

            return Http::response(['resultCode' => 0, 'result' => ['order' => ['id' => 55, 'status' => $status, 'amount' => 349, 'currency' => 'SAR', 'reference' => $payment->reference]]]);
        });
        $return = route('payments.return', ['reference' => $payment->reference, 'token' => $payment->callback_token]);
        $this->get($return)->assertRedirect();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNotSame('active', $owner->company->fresh()->subscription_status);

        $works = true;
        $this->get($return)->assertRedirect();
        $this->get($return)->assertRedirect();
        $this->assertCount(2, $captures);
        $this->assertSame('CAPTURE', $captures[1]['apiOperation']);
        $this->assertSame(55, $captures[1]['order']['id']);
        $this->assertEquals(349, $captures[1]['transaction']['amount']);
        $this->assertSame($payment->reference, $captures[1]['transaction']['transactionReference']);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $owner->company->fresh()->subscription_status);
    }

    public function test_wallet_pays_once_and_never_goes_below_zero(): void
    {
        $this->freezeSecond();
        Http::fake();
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $wallet = app(\App\Services\Wallet::class);
        $wallet->change($owner->company_id, 14899, (string) Str::uuid(), null, 'Opening credit');
        $pay = ['plan' => 'starter', 'method' => 'wallet', 'reference' => (string) Str::uuid()];
        $this->actingAs($owner)->post('/en/subscription/checkout', $pay)->assertSessionHas('error');
        $this->assertDatabaseCount('payment_transactions', 0);

        $wallet->change($owner->company_id, 14901, (string) Str::uuid(), null, 'More credit');
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $company = $owner->company->fresh();
        $this->assertSame([14900, 'starter', 'active'], [$company->wallet_balance, $company->plan, $company->subscription_status]);
        $this->assertTrue($company->subscription_ends_at->equalTo(now()->addYearNoOverflow()));
        $this->assertSame(['wallet', 'paid'], [PaymentTransaction::sole()->payment_method, PaymentTransaction::sole()->status]);
        $this->assertSame($company->wallet_balance, (int) $company->walletEntries()->sum('amount'));
        $this->get('/en/subscription?payment='.$pay['reference'])->assertOk()->assertSee('Payment received.')->assertSee('Starter plan');

        $this->assertNull($wallet->change($owner->company_id, -14901, (string) Str::uuid(), null));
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
        $this->actingAs($owner)->get('/en/subscription/checkout/growth')->assertSee('349.00 SAR more is needed')->assertSee('Recharge wallet')->assertSee('value="349.00"', false);
        $this->post('/en/subscription/wallet', ['amount' => '349.00', 'plan' => 'growth'])->assertRedirect($page);
        $payment = PaymentTransaction::sole();
        $this->assertSame(['wallet', 'growth', 34900, 0], [$payment->purpose, $payment->plan, $payment->amount, $payment->vat]);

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
        $this->assertSame([34900, 1], [$company->wallet_balance, $company->walletEntries()->count()]);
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
        $this->get($payment->callbackUrl())->assertRedirect('/en/wallet?payment='.$payment->reference);
        $this->get('/en/wallet?payment='.$payment->reference)->assertOk()->assertSee('The money is in your wallet.')->assertSee('Wallet recharge');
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

    public function test_noon_accepts_the_short_key_and_the_ready_made_value(): void
    {
        $ready = base64_encode('biz.app:key');
        foreach (['key', $ready, 'Key '.$ready, ' Key_Test '.$ready.' '] as $value) {
            config(['services.payment.noon.auth_key' => $value]);
            $client = (new \ReflectionMethod(NoonPayment::class, 'client'))->invoke(app(NoonPayment::class));
            $this->assertSame('Key '.$ready, $client->getOptions()['headers']['Authorization']);
        }
    }

    public function test_plans_come_from_the_admin_pricing_page(): void
    {
        $owner = $this->owner();
        $this->fakeGateway($state = (object) ['result' => 'CAPTURED']);
        PricingPlan::where('code', 'launch')->sole()->update(['name_en' => 'Launch Plus', 'price' => 1000, 'price_from' => false]);
        PricingPlan::where('code', 'enterprise')->sole()->update(['price' => 5999, 'price_from' => true]);
        PricingPlan::where('code', 'starter')->sole()->update(['active' => false]);
        $this->actingAs($owner)->get('/en/subscription')->assertOk()->assertSee('Launch Plus')->assertSee('1,000')->assertSee('No payment needed')
            ->assertDontSee('checkout/starter', false)->assertDontSee('checkout/enterprise', false)->assertDontSee('checkout/essential', false);
        $this->get('/en/subscription/checkout/launch')->assertOk()->assertSee('Launch Plus plan, 1 year')->assertSee('1,000.00');
        foreach (['starter', 'enterprise', 'essential'] as $code) {
            $this->get('/en/subscription/checkout/'.$code)->assertRedirect('/en/subscription');
            $this->post('/en/subscription/checkout', ['plan' => $code])->assertSessionHasErrors('plan');
            $this->app['cache']->flush();
        }
        $this->get('/en/subscription/checkout/unknown')->assertNotFound();

        PricingPlan::where('code', 'launch')->sole()->update(['price' => 1200]);
        $this->post('/en/subscription/checkout', ['plan' => 'launch', 'method' => 'card', 'amount' => 100000])->assertSessionHas('error');
        $this->assertDatabaseCount('payment_transactions', 0);
        $this->post('/en/subscription/checkout', ['plan' => 'launch', 'method' => 'card', 'amount' => 120000])->assertRedirect();
        $this->assertEquals(1200.00, $state->sent['amount']);
        $this->post(PaymentTransaction::sole()->callbackUrl(true))->assertOk();
        $this->assertSame(['launch', 'active'], [$owner->company->fresh()->plan, $owner->company->fresh()->subscription_status]);
    }

    public function test_paid_plan_is_shown_instead_of_the_free_access_it_follows(): void
    {
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay(), 'access_granted_until' => now()->addMonth()]);
        $this->actingAs($owner->fresh())->get('/en/subscription')->assertSee('plan is active until')->assertDontSee('Complimentary');
        $owner->company->update(['plan' => 'growth', 'subscription_status' => 'active', 'subscription_ends_at' => $end = now()->addMonth()->addYear()]);
        $this->actingAs($owner->fresh())->get('/en/subscription')->assertOk()->assertDontSee('plan is active until')->assertSee($end->format('d M Y'));
    }

    public function test_every_successful_payment_gets_one_invoice(): void
    {
        $owner = $this->owner();
        $owner->company->update(['trial_ends_at' => now()->subDay()]);
        $this->fakeGateway($state = (object) ['result' => 'DECLINED']);
        $this->actingAs($owner)->post('/en/subscription/checkout', ['plan' => 'growth'])->assertRedirect();
        $payment = PaymentTransaction::sole();
        $this->post($payment->callbackUrl(true));
        $this->assertDatabaseCount('invoices', 0);

        $state->result = 'CAPTURED';
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->post($payment->callbackUrl(true))->assertOk();
        $invoice = Invoice::sole();
        $this->assertSame(['INV-000001', 34900, 4552], [$invoice->number(), $invoice->amount, $invoice->vat]);
        $this->actingAs($owner)->get('/en/subscription?payment='.$payment->reference)->assertOk()->assertSee('/en/subscription/invoices/'.$invoice->id, false);
        $this->get('/en/invoices')->assertOk()->assertSee('INV-000001');

        // Later changes to the plan or company do not change the invoice.
        PricingPlan::where('code', 'growth')->sole()->update(['name_en' => 'Renamed', 'price' => 999]);
        $owner->company->update(['name' => 'New name']);
        foreach (['en', 'ar'] as $locale) {
            $pdf = $this->get("/{$locale}/subscription/invoices/{$invoice->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'inline; filename="INV-000001.pdf"');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
        $this->invoiceText($invoice)->assertSee('Growth plan')->assertSee('Test Company')->assertDontSee('Renamed')->assertDontSee('Priority support')
            ->assertSeeInOrder(['303.48', 'VAT (15%)', '45.52', 'Total paid', '349.00']);
        $this->invoiceText($invoice, 'ar')->assertSee('dir="rtl"', false)->assertSee('فاتورة')->assertDontSee('Invoice number');
        $this->invoiceText($invoice)->assertDontSee('رقم الفاتورة');

        // The QR code waits for the registered name and a real VAT number.
        $this->assertNull($invoice->qr(['legal_name_en' => 'Seller LLC', 'vat_number' => '123']));
        $this->assertSame("\x01\x0ASeller LLC\x02\x0F310000000000003\x03\x14".$invoice->issued_at->copy()->utc()->format('Y-m-d\TH:i:s\Z')."\x04\x06349.00\x05\x0545.52",
            base64_decode($invoice->qr(['legal_name_en' => 'Seller LLC', 'vat_number' => '310000000000003'])));

        // A wrong VAT number saved with the invoice gives way to the corrected one, a real one stays.
        config(['homepage.settings.vat_number' => '310000000000003']);
        foreach (['002541' => '310000000000003', '399999999999993' => '399999999999993'] as $saved => $shown) {
            $invoice->details = ['seller' => ['vat_number' => (string) $saved]] + $invoice->details;
            $this->assertSame($shown, $invoice->seller()['vat_number']);
        }

        // A recharge and a payment from the wallet each get their own.
        $this->post('/en/subscription/wallet', ['amount' => '2000'])->assertRedirect();
        $this->post(PaymentTransaction::latest('id')->first()->callbackUrl(true))->assertOk();
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'wallet', 'reference' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame([1, 2, 3], Invoice::orderBy('id')->pluck('sequence')->all());
        $this->actingAs($owner->fresh())->get('/en/wallet')->assertOk()->assertSee('Wallet recharge')->assertSee('INV-000002')->assertSee('INV-000003')->assertSee('1,001.00');
        $this->get('/en/wallet?recharge=1')->assertOk()->assertSee('data-dialog-auto-open', false)->assertSee('Recent transactions');
        $this->get('/en/wallet?type=in')->assertSee('INV-000002')->assertDontSee('INV-000003');
        $this->get('/en/wallet?type=out')->assertSee('INV-000003')->assertDontSee('INV-000002');
        $this->get('/ar/wallet')->assertOk()->assertSee('جميع العمليات');
        $this->invoiceText(Invoice::where('sequence', 2)->sole())->assertSee('Wallet recharge receipt')->assertDontSee('VAT (15%)');

        // A shared link opens this invoice without a login, but no other one and not forever.
        $shared = $invoice->shareUrl();
        $this->actingAs($owner->fresh())->get('/en/invoices')->assertOk()->assertSee('data-share-link', false);
        auth()->logout();
        $this->get('/en/subscription/invoices/'.$invoice->id)->assertRedirect('/en/login');
        $this->get($shared)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get(str_replace('/shared-invoices/'.$invoice->id, '/shared-invoices/'.Invoice::where('sequence', 2)->value('id'), $shared))->assertForbidden();
        $this->get('/en/shared-invoices/'.$invoice->id)->assertForbidden();
        $this->travel(Invoice::SHARE_DAYS + 1)->days();
        $this->get($shared)->assertForbidden();
        $this->travelBack();

        $this->actingAs($this->owner('other@example.test'))->get('/en/subscription/invoices/'.$invoice->id)->assertNotFound();
        $this->get('/en/invoices')->assertOk()->assertDontSee('INV-000001');
        $this->get('/en/wallet')->assertOk()->assertDontSee('INV-000002')->assertSee('No wallet activity yet.');
        $this->get('/en/subscriptions/'.$owner->company_id.'/invoices/'.$invoice->id)->assertForbidden();
        $admin = User::factory()->create();
        app(\App\Services\PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->get('/en/subscriptions/'.$owner->company_id.'/edit')->assertOk()->assertSee('INV-000003');
        $this->get('/en/subscriptions/'.$owner->company_id.'/invoices/'.$invoice->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/en/subscriptions/'.User::where('email', 'other@example.test')->value('company_id').'/invoices/'.$invoice->id)->assertNotFound();
    }

    public function test_discount_code_lowers_the_payment_and_works_once_per_company(): void
    {
        $owner = $this->owner();
        $this->fakeGateway($state = (object) ['result' => 'CAPTURED']);
        DiscountCode::create(['code' => 'SAVE20', 'percent' => 20, 'max_uses' => 1]);
        DiscountCode::create(['code' => 'OLD', 'percent' => 20, 'expires_on' => now()->subDay()]);
        DiscountCode::create(['code' => 'OFF', 'percent' => 20, 'active' => false]);
        $page = '/en/subscription/checkout/growth';
        $this->actingAs($owner)->get($page)->assertOk()->assertSee('name="discount_code"', false);
        foreach (['NOPE', 'OLD', 'OFF'] as $code) {
            $this->from($page)->post('/en/subscription/discount', ['discount_code' => $code])->assertRedirect($page)->assertSessionHasErrors('discount_code');
        }
        $this->from($page)->post('/en/subscription/discount', ['discount_code' => ' save20 '])->assertRedirect($page)->assertSessionHasNoErrors();
        $this->get($page)->assertOk()->assertSeeInOrder(['SAVE20', 'Subtotal', '303.48', 'Discount', '20%', '60.70', 'VAT (15%)', '36.42', 'Total to pay', '279.20']);

        // Removing it brings the full price back, and a page showing the old total cannot be paid.
        $this->post('/en/subscription/discount', ['discount_code' => '']);
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'card', 'amount' => 27920])->assertSessionHas('error');
        $this->assertDatabaseCount('payment_transactions', 0);

        $this->post('/en/subscription/discount', ['discount_code' => 'SAVE20']);
        $this->post('/en/subscription/checkout', ['plan' => 'growth', 'method' => 'card', 'amount' => 27920])->assertRedirect();
        $this->assertEquals(279.20, $state->sent['amount']);
        $payment = PaymentTransaction::sole();
        $this->post($payment->callbackUrl(true))->assertOk();
        $this->assertSame('active', $owner->company->fresh()->subscription_status);
        $this->actingAs($owner->fresh())->get('/en/subscription/invoices/'.Invoice::sole()->id)->assertOk();
        $this->invoiceText(Invoice::sole())
            ->assertSeeInOrder(['Subtotal', '303.48', 'SAVE20', '60.70', 'Taxable amount', '242.78', 'VAT (15%)', '36.42', '279.20']);

        $this->get($page)->assertOk()->assertSee('349.00')->assertDontSee('279.20');
        $this->from($page)->post('/en/subscription/discount', ['discount_code' => 'SAVE20'])->assertSessionHasErrors(['discount_code' => 'Your company has already used this discount code.']);
        $this->actingAs($this->owner('other@example.test'))->from($page)->post('/en/subscription/discount', ['discount_code' => 'SAVE20'])->assertSessionHasErrors(['discount_code' => 'This discount code is not valid.']);
    }

    public function test_discount_code_with_the_wallet_is_charged_once(): void
    {
        $owner = $this->owner();
        app(\App\Services\Wallet::class)->change($owner->company_id, 50000, (string) Str::uuid(), null, 'Opening credit');
        DiscountCode::create(['code' => 'HALF', 'percent' => 50]);
        $this->actingAs($owner)->post('/en/subscription/discount', ['discount_code' => 'half']);
        $pay = ['plan' => 'growth', 'method' => 'wallet', 'reference' => (string) Str::uuid(), 'amount' => 17450];
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $this->post('/en/subscription/checkout', $pay)->assertRedirect('/en/subscription?payment='.$pay['reference']);
        $this->assertSame(32550, $owner->company->fresh()->wallet_balance);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_only_subscription_admins_manage_discount_codes(): void
    {
        $url = '/en/settings/discount-codes';
        $this->actingAs($this->owner())->get($url)->assertForbidden();
        $this->post($url, ['code' => 'FREE', 'percent' => 99])->assertForbidden();
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('No discount codes yet.');
        $this->post($url, ['code' => 'bad code', 'percent' => 100])->assertSessionHasErrors(['code', 'percent']);
        $this->post($url, ['code' => 'summer-10', 'percent' => 10, 'max_uses' => 5, 'expires_on' => now()->addWeek()->toDateString()])->assertSessionHasNoErrors();
        $this->post($url, ['code' => 'SUMMER-10', 'percent' => 10])->assertSessionHasErrors('code');
        $code = DiscountCode::sole();
        $this->patch($url.'/'.$code->id, ['active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($code->fresh()->active);
        $this->get('/ar/settings/discount-codes')->assertOk()->assertSee('SUMMER-10')->assertSee('رموز الخصم');
    }
}
