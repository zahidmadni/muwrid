<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\PaymentTransaction;
use App\Services\PaymentManager;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class SubscriptionController extends Controller
{
    public function __construct(private readonly PaymentManager $payments, private readonly SubscriptionCheckoutService $checkout) {}

    public function index(Request $request)
    {
        $reference = $request->query('payment');

        return view('dashboard.subscription', [
            'plans' => config('subscriptions.plans'),
            'gateway' => $this->onStripe($request->user()->company) ? null : $this->payments->defaultMethod(),
            'payment' => is_string($reference)
                ? PaymentTransaction::where('company_id', $request->user()->company_id)->where('reference', $reference)->first()
                : null,
        ]);
    }

    private function onStripe(Company $company): bool
    {
        return $company->stripe_subscription_id
            && in_array($company->subscription_status, ['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'paused']);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate(['plan' => ['required', Rule::in(array_keys(config('subscriptions.plans')))]]);
        $plan = config('subscriptions.plans.'.$data['plan']);
        $company = $request->user()->company;
        if ($company->is_suspended) {
            return back()->with('error', __('Your workspace is suspended. Contact the platform administrator before subscribing.'));
        }
        $onStripe = $this->onStripe($company);
        if (! $onStripe && $method = $this->payments->defaultMethod()) {
            if (! $this->checkout->canBuy($company, $data['plan'])) {
                return back()->with('error', __('payments.cheaper_plan'));
            }
            $payment = $this->checkout->start($request->user(), $data['plan'], $method);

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
