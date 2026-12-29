<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Client\PendingRequest;

/** https://docs.geidea.net/docs/geidea-checkout-v2 */
class GeideaPayment extends BasePayment
{
    protected const CODE = 'geidea';

    protected const REQUIRED = ['public_key', 'api_password', 'checkout_url'];

    protected function client(): PendingRequest
    {
        return parent::client()->withBasicAuth($this->config('public_key'), $this->config('api_password'));
    }

    public function pay(PaymentTransaction $transaction, ?string $phone = null): array
    {
        $amount = number_format($transaction->decimalAmount(), 2, '.', '');
        $timestamp = now()->format('n/j/Y g:i:s A');
        $signature = base64_encode(hash_hmac('sha256',
            $this->config('public_key').$amount.$transaction->currency.$transaction->reference.$timestamp,
            $this->config('api_password'), true));

        $response = $this->client()->post('/payment-intent/api/v2/direct/session', [
            'amount' => $amount,
            'currency' => $transaction->currency,
            'timestamp' => $timestamp,
            'merchantReferenceId' => $transaction->reference,
            'signature' => $signature,
            'paymentOperation' => 'Pay',
            'language' => $transaction->locale === 'ar' ? 'ar' : 'en',
            'appearance' => ['uiMode' => 'redirection'],
            'callbackUrl' => $transaction->callbackUrl(true),
            'returnUrl' => $transaction->callbackUrl(),
            'customer' => ['email' => $transaction->user->email],
            'initiatedBy' => 'Internet',
        ]);
        if ($this->rejected($response) || $response->json('responseCode') !== '000' || $response->json('detailedResponseCode') !== '000') {
            return $this->failed($transaction, ['http' => $response->status(),
                'code' => $response->json('responseCode').'.'.$response->json('detailedResponseCode'), 'error' => $response->json('detailedResponseMessage')]);
        }
        $session = $response->json('session.id');

        return $this->checkout($transaction, $session, is_string($session) && $session !== ''
            ? rtrim($this->config('checkout_url'), '/').'/?'.rawurlencode($session) : null);
    }

    public function status(PaymentTransaction $transaction): string
    {
        // The order only exists once the customer starts paying, so it is looked up by our own reference.
        $response = $this->client()->get('/pgw/api/v1/direct/order', ['MerchantReferenceId' => $transaction->reference]);
        if ($response->notFound()) {
            return 'pending';
        }
        $body = $response->throw()->json();
        // The documentation shows one "order"; the live API answers with an "orders" list.
        $orders = data_get($body, 'orders') ?? array_filter([data_get($body, 'order')]);

        $result = 'pending';
        foreach ($orders as $order) {
            $status = data_get($order, 'status');
            if (! in_array($status, ['Success', 'Failed'], true)) {
                continue;
            }
            if (! $transaction->matches(data_get($order, 'amount'), data_get($order, 'currency'), data_get($order, 'merchantReferenceId'))) {
                throw $this->mismatch();
            }
            // "Success" alone also covers orders that were authorised or refunded.
            if ($status === 'Success' && data_get($order, 'detailedStatus') === 'Paid') {
                return 'paid';
            }
            if ($status === 'Failed') {
                $result = 'failed';
            }
        }

        return $result;
    }
}
