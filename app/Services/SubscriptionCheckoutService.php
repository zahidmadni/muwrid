<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** One payment buys one month of a plan. Only a result read from the gateway itself completes it. */
class SubscriptionCheckoutService
{
    public function __construct(private readonly PaymentManager $payments) {}

    /** @return array{amount: int, vat: int} halalas, VAT included in the amount */
    public static function price(string $plan): array
    {
        $net = (int) round(config('subscriptions.plans.'.$plan.'.price') * 100);
        $vat = (int) round($net * config('subscriptions.vat_percent') / 100);

        return ['amount' => $net + $vat, 'vat' => $vat];
    }

    /** A cheaper plan cannot replace a more expensive one that is still paid for. */
    public function canBuy(Company $company, string $plan): bool
    {
        return ! $this->isPaid($company) || config('subscriptions.plans.'.$plan.'.price') >= config('subscriptions.plans.'.$company->plan.'.price', 0);
    }

    /** @return array{redirect_url?: string, message?: string} */
    public function start(User $user, string $plan, string $method): array
    {
        $price = self::price($plan);
        $open = PaymentTransaction::where('company_id', $user->company_id)->where('user_id', $user->id)
            ->where('purpose', 'subscription')->where('plan', $plan)->where('payment_method', $method)->where('amount', $price['amount'])
            ->where('status', 'pending')->whereNotNull('redirect_url')->where('created_at', '>', now()->subMinutes(5))->latest('id')->first();
        if ($open) {
            return ['redirect_url' => $open->redirect_url];
        }

        $transaction = PaymentTransaction::create($price + [
            'reference' => (string) Str::uuid(), 'callback_token' => Str::random(64),
            'company_id' => $user->company_id, 'user_id' => $user->id, 'payment_method' => $method,
            'purpose' => 'subscription', 'plan' => $plan, 'currency' => 'SAR', 'status' => 'pending', 'locale' => app()->getLocale(),
        ]);
        try {
            $payment = $this->payments->driver($method)->pay($transaction);
        } catch (Throwable $exception) {
            // The gateway may still have opened the checkout, so the payment stays pending.
            report($exception);

            return ['message' => __('payments.unavailable')];
        }
        if ($payment['status'] === 'failed') {
            $this->fail($transaction, $payment['message']);
        }

        return $payment;
    }

    /** Reads the result from the gateway the payment was started with, even if the default changed since. */
    public function synchronize(PaymentTransaction $transaction): PaymentTransaction
    {
        if ($transaction->status === 'paid') {
            return $transaction;
        }
        $transaction->update(['last_checked_at' => now()]);
        // A failed payment is checked again too: some gateways let the customer retry on the same page.
        $status = $this->payments->driver($transaction->payment_method)->status($transaction);
        if ($status === 'paid') {
            $this->complete($transaction);
        } elseif ($status === 'failed') {
            $this->fail($transaction, __('payments.not_completed'));
        }

        return $transaction->fresh();
    }

    /** Payments whose customer never came back and whose notification never arrived. */
    public function reconcile(): int
    {
        $checked = 0;
        PaymentTransaction::where('status', 'pending')->whereBetween('created_at', [now()->subDays(7), now()->subMinutes(5)])
            ->eachById(function (PaymentTransaction $transaction) use (&$checked) {
                // Wait longer after each check: gateways throttle repeated polling.
                $age = $transaction->created_at->diffInSeconds(now());
                if ($transaction->last_checked_at?->gt(now()->subSeconds(max(300, (int) ($age / 3))))) {
                    return;
                }
                $checked++;
                try {
                    $this->synchronize($transaction);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

        return $checked;
    }

    private function complete(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $company = Company::whereKey($transaction->company_id)->lockForUpdate()->firstOrFail();
            $transaction = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            if ($transaction->status === 'paid') {
                return;
            }
            $transaction->update(['status' => 'paid', 'paid_at' => now(), 'failure_reason' => null]);

            // Free days are kept, and the same plan is extended. A different plan starts today.
            $start = collect([
                now(),
                $company->onTrial() ? $company->trial_ends_at : null,
                $company->access_granted_until,
                $this->isPaid($company) && $company->plan === $transaction->plan ? $company->subscription_ends_at : null,
            ])->filter()->max();
            $company->update([
                'plan' => $transaction->plan, 'subscription_status' => 'active', 'cancel_at_period_end' => false,
                'subscription_ends_at' => $start->copy()->addMonthNoOverflow(),
                'trial_ends_at' => $company->onTrial() ? now() : $company->trial_ends_at,
            ]);
        }, 3);
    }

    private function fail(PaymentTransaction $transaction, string $reason): void
    {
        PaymentTransaction::whereKey($transaction->id)->where('status', '!=', 'paid')->update(['status' => 'failed', 'failure_reason' => $reason]);
    }

    private function isPaid(Company $company): bool
    {
        return $company->subscription_status === 'active' && (bool) $company->subscription_ends_at?->isFuture();
    }
}
