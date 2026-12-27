<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Client\PendingRequest;

/** https://developers.tap.company/reference/create-a-charge */
class TapPayment extends BasePayment
{
    protected const CODE = 'tap';

    protected const REQUIRED = ['secret_key'];

    protected function client(): PendingRequest
    {
        return parent::client()->withToken($this->config('secret_key'));
    }

    public function pay(PaymentTransaction $transaction): array
    {
        $response = $this->client()->post('/charges', [
            'amount' => $transaction->decimalAmount(),
            'currency' => $transaction->currency,
            'threeDSecure' => true,
            'save_card' => false,
            'description' => __('payments.description', ['app' => config('app.name'), 'plan' => $transaction->plan]),
            'reference' => ['transaction' => $transaction->reference, 'order' => $transaction->reference],
            'customer' => ['first_name' => $transaction->user->name, 'email' => $transaction->user->email],
            'source' => ['id' => 'src_all'],
            'redirect' => ['url' => $transaction->callbackUrl()],
            'post' => ['url' => $transaction->callbackUrl(true)],
        ]);
        if ($this->rejected($response)) {
            return $this->failed($transaction, ['http' => $response->status(), 'code' => $response->json('errors.0.code'), 'error' => $response->json('errors.0.description')]);
        }

        return $this->checkout($transaction, $response->json('id'), $response->json('transaction.url'));
    }

    public function status(PaymentTransaction $transaction): string
    {
        if (! $transaction->gateway_reference) {
            return 'pending';
        }
        $charge = $this->client()->get('/charges/'.rawurlencode($transaction->gateway_reference))->throw()->json();
        if (data_get($charge, 'id') !== $transaction->gateway_reference
            || ! $transaction->matches(data_get($charge, 'amount'), data_get($charge, 'currency'), data_get($charge, 'reference.transaction'))) {
            throw $this->mismatch();
        }

        return match (data_get($charge, 'status')) {
            'CAPTURED' => 'paid',
            'ABANDONED', 'CANCELLED', 'FAILED', 'DECLINED', 'RESTRICTED', 'VOID', 'TIMEDOUT' => 'failed',
            default => 'pending',
        };
    }
}
