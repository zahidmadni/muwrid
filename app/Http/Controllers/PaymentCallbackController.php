<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\SubscriptionCheckoutService;
use Throwable;

/** Nothing in the gateway's request is trusted. It only prompts us to ask the gateway for the result. */
class PaymentCallbackController extends Controller
{
    public function __construct(private readonly SubscriptionCheckoutService $checkout) {}

    /** The customer's browser coming back from the payment page. */
    public function returned(string $reference, string $token)
    {
        $transaction = $this->synchronize($reference, $token);

        // A recharge started at checkout goes back there, to pay for the plan with the new balance.
        $page = match (true) {
            $transaction->purpose !== 'wallet' => ['subscription', []],
            (bool) $transaction->plan => ['subscription.show', ['plan' => $transaction->plan]],
            default => ['wallet', []],
        };

        return redirect()->route($page[0], $page[1] + ['siteLocale' => $transaction->locale, 'payment' => $transaction->reference], 303)
            ->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    /** The gateway's server telling us something changed. */
    public function notify(string $reference, string $token)
    {
        $status = $this->synchronize($reference, $token)->status;

        // Anything but a 2xx asks the gateway to notify us again.
        return response()->json(['status' => $status], $status === 'pending' ? 503 : 200, ['Cache-Control' => 'no-store']);
    }

    private function synchronize(string $reference, string $token): PaymentTransaction
    {
        $transaction = PaymentTransaction::where('reference', $reference)->first();
        abort_unless($transaction && hash_equals($transaction->callback_token, $token), 404);
        try {
            return $this->checkout->synchronize($transaction);
        } catch (Throwable $exception) {
            // A timeout or a mismatch does not prove the payment failed.
            report($exception);

            return $transaction->fresh();
        }
    }
}
