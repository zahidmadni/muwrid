<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\PaymentTransaction;
use App\Services\PaymentManager;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class SubscriptionController extends Controller
{
    public function __construct(private readonly PaymentManager $payments, private readonly SubscriptionCheckoutService $checkout) {}

    public function index(Request $request)
    {
        return view('dashboard.subscription', [
            'plans' => config('subscriptions.plans'),
            'direct' => $this->usesStripe($request->user()->company),
            'checkout' => $this->checkout,
            'entries' => $request->user()->can('manage subscription')
                ? $request->user()->company->walletEntries()->with('payment:id,plan')->latest('id')->limit(5)->get() : collect(),
            'payment' => $this->paymentResult($request),
            'canRecharge' => $this->canRecharge($request->user()->company),
        ]);
    }

    /** The payment the buyer just came back from, only when it is their company's. */
    private function paymentResult(Request $request): ?PaymentTransaction
    {
        $reference = $request->query('payment');

        return is_string($reference)
            ? PaymentTransaction::where('company_id', $request->user()->company_id)->where('reference', $reference)->first()
            : null;
    }

    private function canRecharge(Company $company): bool
    {
        return ! $company->is_suspended && ! $this->usesStripe($company) && $this->payments->options()['card'];
    }

    public function recharge(Request $request)
    {
        $limits = config('subscriptions.recharge');
        $data = $request->validateWithBag('recharge', [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.$limits['min'], 'max:'.$limits['max']],
            'plan' => ['nullable', Rule::in(array_keys(config('subscriptions.plans')))],
        ], [], ['amount' => __('payments.amount')]);
        if (! $this->canRecharge($request->user()->company)) {
            return back()->with('error', __('payments.option_unavailable'));
        }
        $payment = $this->checkout->recharge($request->user(), (int) round($data['amount'] * 100), $this->payments->defaultMethod(), $data['plan'] ?? null);

        return isset($payment['redirect_url']) ? redirect()->away($payment['redirect_url']) : back()->with('error', $payment['message']);
    }

    /** Stripe has its own checkout, so its customers skip ours. */
    private function usesStripe(Company $company): bool
    {
        return $this->onStripe($company)
            || (! $this->payments->defaultMethod() && config('subscriptions.secret') && config('subscriptions.plans.starter.stripe_price'));
    }

    public function show(Request $request)
    {
        $plan = (string) $request->route('plan');
        abort_unless(array_key_exists($plan, config('subscriptions.plans')), 404);
        $company = $request->user()->company;
        if ($company->is_suspended || $this->usesStripe($company) || ! $this->checkout->canBuy($company, $plan)) {
            return to_route('subscription', array_filter(['payment' => $request->query('payment')], 'is_string'));
        }
        $price = SubscriptionCheckoutService::price($plan);
        $start = $this->checkout->periodStart($company, $plan);

        return response()->view('dashboard.checkout', [
            'key' => $plan, 'plan' => config('subscriptions.plans.'.$plan), 'price' => $price, 'company' => $company,
            'start' => $start, 'end' => $start->copy()->addMonthNoOverflow(),
            'walletEnough' => $company->wallet_balance >= $price['amount'],
            'options' => $this->payments->options(), 'canRecharge' => $this->canRecharge($company), 'payment' => $this->paymentResult($request), 'reference' => (string) Str::uuid(),
        ])->header('Cache-Control', 'no-store');
    }

    private function onStripe(Company $company): bool
    {
        return $company->stripe_subscription_id
            && in_array($company->subscription_status, ['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'paused']);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(config('subscriptions.plans')))],
            'method' => ['sometimes', Rule::in(['wallet', 'card', 'tabby', 'tamara'])],
            'reference' => ['required_if:method,wallet', 'uuid'],
            'phone' => ['nullable', 'required_if:method,tabby,tamara', 'string', 'max:20'],
        ], ['phone.required_if' => __('payments.phone_required')]);
        $option = $data['method'] ?? 'card';
        $plan = config('subscriptions.plans.'.$data['plan']);
        $company = $request->user()->company;
        if ($company->is_suspended) {
            return back()->with('error', __('Your workspace is suspended. Contact the platform administrator before subscribing.'));
        }
        $onStripe = $this->onStripe($company);
        if (! $onStripe && $option === 'wallet') {
            if (! $this->checkout->canBuy($company, $data['plan'])) {
                return to_route('subscription')->with('error', __('payments.cheaper_plan'));
            }
            $payment = $this->checkout->payFromWallet($request->user(), $data['plan'], $data['reference']);

            return $payment ? to_route('subscription', ['payment' => $payment->reference]) : back()->with('error', __('payments.wallet_low'));
        }
        if (! $onStripe && $method = $this->payments->defaultMethod()) {
            if (! $this->payments->options()[$option]) {
                return back()->with('error', __('payments.option_unavailable'));
            }
            $phone = null;
            if ($option !== 'card') {
                // 05…, 5…, 9665… and +9665… are the same Saudi mobile.
                $phone = preg_replace('/^(00966|966|0)/', '', preg_replace('/\D/', '', $data['phone']));
                if (! preg_match('/^5\d{8}$/', $phone)) {
                    throw ValidationException::withMessages(['phone' => __('payments.phone_required')]);
                }
            }
            if (! $this->checkout->canBuy($company, $data['plan'])) {
                return back()->with('error', __('payments.cheaper_plan'));
            }
            $payment = $this->checkout->start($request->user(), $data['plan'], $method, $option, $phone);

            return isset($payment['redirect_url']) ? redirect()->away($payment['redirect_url']) : back()->with('error', $payment['message']);
        }
        if (! config('subscriptions.secret') || ! $plan['stripe_price']) {
            return back()->with('error', __('Online billing is not configured yet. Your free trial works without a payment method. Contact your administrator to enable payments.'));
        }
        if ($onStripe) {
            return $this->portal($request);
        }
        try {
            $stripe = new StripeClient(config('subscriptions.secret'));
            if (! $company->stripe_customer_id) {
                $customer = $stripe->customers->create(['name' => $company->name, 'email' => $request->user()->email, 'metadata' => ['company_id' => $company->id]], ['idempotency_key' => 'company-'.$company->id]);
                $company->update(['stripe_customer_id' => $customer->id]);
            }
            if ($company->onTrial() && $company->trial_ends_at->timestamp <= now()->addHours(49)->timestamp) {
                return back()->with('error', __('Your free trial ends soon. To keep your remaining free time, please subscribe after the trial ends.'));
            }
            $subscription = ['metadata' => ['company_id' => (string) $company->id, 'plan' => $data['plan']]];
            if ($company->onTrial() && $company->trial_ends_at->timestamp > now()->addHours(49)->timestamp) {
                $subscription['trial_end'] = $company->trial_ends_at->timestamp;
            }
            $session = $stripe->checkout->sessions->create(['mode' => 'subscription', 'customer' => $company->stripe_customer_id, 'line_items' => [['price' => $plan['stripe_price'], 'quantity' => 1]], 'subscription_data' => $subscription, 'success_url' => route('subscription').'?checkout=success', 'cancel_url' => route('subscription'), 'client_reference_id' => (string) $company->id], ['idempotency_key' => 'checkout-'.$company->id.'-'.$data['plan'].'-'.floor(time() / 1800)]);

            return redirect()->away($session->url);
        } catch (ApiErrorException $e) {
            report($e);

            return back()->with('error', __('Billing is temporarily unavailable. Please try again later.'));
        }
    }

    public function portal(Request $request)
    {
        $company = $request->user()->company;
        if (! config('subscriptions.secret') || ! $company->stripe_customer_id) {
            return back()->with('error', __('No billing account is connected yet.'));
        }
        try {
            $session = (new StripeClient(config('subscriptions.secret')))->billingPortal->sessions->create(['customer' => $company->stripe_customer_id, 'return_url' => route('subscription')]);

            return redirect()->away($session->url);
        } catch (ApiErrorException $e) {
            report($e);

            return back()->with('error', __('The billing portal is temporarily unavailable.'));
        }
    }
}
