<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

/** https://docs.noonpayments.com/payment-api/reference/initiate */
class NoonPayment extends BasePayment
{
    protected const CODE = 'noon';

    protected const REQUIRED = ['business_id', 'app_id', 'app_key', 'category'];

    protected function client(): PendingRequest
    {
        $key = base64_encode(trim($this->config('business_id')).'.'.trim($this->config('app_id')).':'.trim($this->config('app_key')));

        return parent::client()->withHeaders(['Authorization' => 'Key '.$key]);
    }

    public function pay(PaymentTransaction $transaction): array
    {
        $response = $this->client()->post('/payment/v1/order', [
            'apiOperation' => 'INITIATE',
            'order' => [
                'reference' => $transaction->reference,
                'amount' => $transaction->decimalAmount(),
                'currency' => $transaction->currency,
                // Noon allows 50 characters without repeated or outer spaces.
                'name' => Str::squish(Str::limit(__('payments.description', ['app' => config('app.name'), 'plan' => $transaction->plan], 'en'), 50, '')),
                'channel' => 'WEB',
                'category' => $this->config('category'),
            ],
            'configuration' => [
                'paymentAction' => 'SALE',
                'locale' => $transaction->locale === 'ar' ? 'ar' : 'en',
                'returnUrl' => $transaction->callbackUrl(),
            ],
        ]);
        if ($this->rejected($response) || $response->json('resultCode') !== 0) {
            return $this->failed($transaction, ['http' => $response->status(), 'code' => $response->json('resultCode'), 'error' => $response->json('message')]);
        }

        return $this->checkout($transaction, $response->json('result.order.id'), $response->json('result.checkoutData.postUrl'));
    }

    public function status(PaymentTransaction $transaction): string
    {
        if (! $transaction->gateway_reference) {
            return 'pending';
        }
        $order = $this->client()->get('/payment/v1/order/'.rawurlencode($transaction->gateway_reference))->throw()->json('result.order');
        if ((string) data_get($order, 'id') !== $transaction->gateway_reference
            || ! $transaction->matches(data_get($order, 'amount'), data_get($order, 'currency'), data_get($order, 'reference'))) {
            throw $this->mismatch();
        }

        return match (data_get($order, 'status')) {
            'CAPTURED' => 'paid',
            'CANCELLED', 'FAILED', 'EXPIRED', 'REJECTED', 'REVERSED', 'REFUNDED' => 'failed',
            default => 'pending',
        };
    }
}
