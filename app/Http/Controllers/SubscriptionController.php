<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\DiscountCode;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\PricingPlan;
use App\Services\PaymentManager;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
        $direct = $this->usesStripe($request->user()->company);

        return view('dashboard.subscription', [
            'plans' => $this->plans($direct),
            'direct' => $direct,
            'checkout' => $this->checkout,
            'payment' => $this->paymentResult($request),
            'canRecharge' => $this->canRecharge($request->user()->company),
        ]);
    }

    /** Every change to the wallet: recharges, plan payments and credit from the administrator. */
    public function wallet(Request $request)
    {
        $company = $request->user()->company;
        $type = in_array($request->query('type'), ['in', 'out'], true) ? $request->query('type') : null;

        return view('dashboard.wallet', [
            'company' => $company, 'type' => $type,
            'in' => (int) $company->walletEntries()->where('amount', '>', 0)->sum('amount'),
            'out' => abs((int) $company->walletEntries()->where('amount', '<', 0)->sum('amount')),
            'entries' => $company->walletEntries()->with('payment.invoice')
                ->when($type, fn ($query) => $query->where('amount', $type === 'in' ? '>' : '<', 0))
                ->latest('id')->paginate(15)->withQueryString(),
            'payment' => $this->paymentResult($request),
            'canRecharge' => $this->canRecharge($company),
        ]);
    }

    public function invoices(Request $request)
    {
        return view('dashboard.invoices', ['invoices' => Invoice::where('company_id', $request->user()->company_id)->latest('sequence')->paginate(15)]);
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->company_id === $request->user()->company_id, 404);

        return $invoice->document();
    }

    /** The signature in the link is the permission. */
    public function sharedInvoice(Invoice $invoice)
    {
        return $invoice->document();
    }

    /** The plans managed under Settings > Pricing. Stripe only knows the ones in config. */
    private function plans(bool $stripe): array
    {
        if ($stripe) {
            return array_map(fn (array $plan) => [
                'name' => __($plan['name']), 'description' => __($plan['description']), 'features' => array_map(fn ($feature) => __($feature), $plan['features']),
                'price' => $plan['price'], 'from' => false, 'featured' => false, 'action' => __('dashboard.choose_plan', ['plan' => __($plan['name'])]),
            ], config('subscriptions.plans'));
        }
        $arabic = app()->isLocale('ar');

        return PricingPlan::withActiveStatus()->orderBy('position')->orderBy('id')->get()->mapWithKeys(fn (PricingPlan $plan) => [$plan->code => [
            'name' => $arabic ? $plan->name_ar : $plan->name_en, 'description' => $arabic ? $plan->audience_ar : $plan->audience_en,
            'features' => array_map(fn (array $feature) => $feature[$arabic ? 1 : 0], $plan->features ?? []),
            'price' => $plan->price, 'from' => $plan->price_from, 'featured' => $plan->featured, 'action' => $arabic ? $plan->action_ar : $plan->action_en,
        ]])->all();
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
            'plan' => ['nullable', Rule::in(PricingPlan::forSale()->pluck('code')->all())],
        ], [], ['amount' => __('payments.amount')]);
        if (! $this->canRecharge($request->user()->company)) {
            return back()->with('error', __('payments.option_unavailable'));
        }
        $payment = $this->checkout->recharge($request->user(), (int) round($data['amount'] * 100), $this->payments->defaultMethod(), $data['plan'] ?? null);

        return isset($payment['redirect_url']) ? redirect()->away($payment['redirect_url']) : back()->with('error', $payment['message']);
    }

    /** Adds the typed code to this visitor's checkout, or removes it when the field is empty. */
    public function discount(Request $request)
    {
        $data = $request->validate(['discount_code' => ['nullable', 'string', 'max:30']], [], ['discount_code' => __('payments.code')]);
        $request->session()->forget('discount_code');
        if (blank($data['discount_code'] ?? null)) {
            return back();
        }
        $code = DiscountCode::where('code', DiscountCode::normalize($data['discount_code']))->first();
        if ($problem = $code ? $code->problem($request->user()->company) : __('payments.code_invalid')) {
            throw ValidationException::withMessages(['discount_code' => $problem]);
        }
        $request->session()->put('discount_code', $code->id);

        return back();
    }

    private function discountCode(Request $request): ?DiscountCode
    {
        $id = $request->session()->get('discount_code');
        $code = $id ? DiscountCode::find($id) : null;

        return $code && ! $code->problem($request->user()->company) ? $code : null;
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
        abort_unless(PricingPlan::where('code', $plan)->exists(), 404);
        $company = $request->user()->company;
        if ($company->is_suspended || $this->usesStripe($company) || ! PricingPlan::forSale()->where('code', $plan)->exists() || ! $this->checkout->canBuy($company, $plan)) {
            return to_route('subscription', array_filter(['payment' => $request->query('payment')], 'is_string'));
        }
        $code = $this->discountCode($request);
        $price = SubscriptionCheckoutService::price($plan, $code);

        $gateway = $this->payments->defaultMethod();

        return response()->view('dashboard.checkout', [
            'address' => $gateway && $this->payments->driver($gateway)->needsAddress() ? $request->session()->get('billing_address', []) : null,
            'key' => $plan, 'plan' => PricingPlan::label($plan), 'price' => $price, 'code' => $code, 'company' => $company,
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
        $company = $request->user()->company;
        $data = $request->validate([
            'plan' => ['required', Rule::in($this->usesStripe($company) ? array_keys(config('subscriptions.plans')) : PricingPlan::forSale()->pluck('code')->all())],
            'amount' => ['sometimes', 'integer'],
            'method' => ['sometimes', Rule::in(['wallet', 'card', 'tabby', 'tamara'])],
            'reference' => ['required_if:method,wallet', 'uuid'],
            'phone' => ['nullable', 'required_if:method,tabby,tamara', 'string', 'max:20'],
            'street' => ['nullable', 'string', 'max:60', 'not_regex:/[:<]/'],
            'city' => ['nullable', 'string', 'max:32', 'not_regex:/[:<]/'],
            'postal_code' => ['nullable', 'digits:5'],
        ], ['phone.required_if' => __('payments.phone_required')], ['street' => __('payments.street'), 'city' => __('payments.city'), 'postal_code' => __('payments.postal_code')]);
        $option = $data['method'] ?? 'card';
        $plan = config('subscriptions.plans.'.$data['plan']);
        if ($company->is_suspended) {
            return back()->with('error', __('Your workspace is suspended. Contact the platform administrator before subscribing.'));
        }
        $onStripe = $this->onStripe($company);
        // The same page sent twice: show the payment it already made.
        if (! $onStripe && $option === 'wallet' && PaymentTransaction::where('company_id', $company->id)->where('reference', $data['reference'])->exists()) {
            return to_route('subscription', ['payment' => $data['reference']]);
        }
        $code = $onStripe ? null : $this->discountCode($request);
        if (! $onStripe && isset($data['amount']) && (int) $data['amount'] !== SubscriptionCheckoutService::price($data['plan'], $code)['amount']) {
            return back()->with('error', __('payments.price_changed'));
        }
        if (! $onStripe && $option === 'wallet') {
            if (! $this->checkout->canBuy($company, $data['plan'])) {
                return to_route('subscription')->with('error', __('payments.cheaper_plan'));
            }
            $payment = $this->checkout->payFromWallet($request->user(), $data['plan'], $data['reference'], $code);

            return $payment ? to_route('subscription', ['payment' => $payment->reference]) : back()->with('error', __('payments.wallet_low'));
        }
        if (! $onStripe && $method = $this->payments->defaultMethod()) {
            if (! $this->payments->options()[$option]) {
                return back()->with('error', __('payments.option_unavailable'));
            }
            $buyer = [];
            if ($option !== 'card') {
                // 05…, 5…, 9665… and +9665… are the same Saudi mobile.
                $phone = preg_replace('/^(00966|966|0)/', '', preg_replace('/\D/', '', $data['phone']));
                if (! preg_match('/^5\d{8}$/', $phone)) {
                    throw ValidationException::withMessages(['phone' => __('payments.phone_required')]);
                }
                $buyer = ['phone' => $phone];
                if ($this->payments->driver($method)->needsAddress()) {
                    $buyer += $request->validate(['street' => ['required'], 'city' => ['required'], 'postal_code' => ['required']], [],
                        ['street' => __('payments.street'), 'city' => __('payments.city'), 'postal_code' => __('payments.postal_code')]);
                    $request->session()->put('billing_address', Arr::except($buyer, 'phone'));
                }
            }
            if (! $this->checkout->canBuy($company, $data['plan'])) {
                return back()->with('error', __('payments.cheaper_plan'));
            }
            $payment = $this->checkout->start($request->user(), $data['plan'], $method, $option, $buyer, $code);

            return isset($payment['redirect_url']) ? redirect()->away($payment['redirect_url']) : back()->with('error', $payment['message']);
        }
        if (! config('subscriptions.secret') || empty($plan['stripe_price'])) {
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
