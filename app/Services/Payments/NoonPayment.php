<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** https://docs.noonpayments.com/payment-api/reference/initiate */
class NoonPayment extends BasePayment
{
    protected const CODE = 'noon';

    protected const REQUIRED = ['auth_key', 'category'];

    /** Noon offers Tabby in Saudi Arabia, but not Tamara. */
    public function supports(string $option): bool
    {
        return in_array($option, ['card', 'tabby'], true);
    }

    public function needsAddress(): bool
    {
        return true;
    }

    protected function client(): PendingRequest
    {
        // Accepts Noon's ready-made value, with or without "Key " in front, or the short key plus the two names.
        $key = trim(preg_replace('/^Key(_\w+)?\s+/i', '', trim($this->config('auth_key'))));
        if (! preg_match('/^[^:]+\.[^:]+:.+$/', (string) base64_decode($key, true))) {
            $key = base64_encode(trim((string) $this->config('business')).'.'.trim((string) $this->config('application')).':'.$key);
        }

        return parent::client()->withHeaders(['Authorization' => 'Key '.$key]);
    }

    public function pay(PaymentTransaction $transaction, array $buyer = []): array
    {
        $tabby = $transaction->option === 'tabby';
        $order = [
            'reference' => $transaction->reference,
            'amount' => $transaction->decimalAmount(),
            'currency' => $transaction->currency,
            // Noon allows 50 characters without repeated or outer spaces.
            'name' => Str::squish(Str::limit($transaction->description('en'), 50, '')),
            'channel' => 'WEB',
            'category' => $this->config('category'),
        ];
        $details = $tabby ? $this->tabbyDetails($transaction, $buyer) : [];
        if ($tabby) {
            $order['items'] = [[
                'name' => Str::ascii($order['name']), 'quantity' => 1, 'unitPrice' => $order['amount'],
                'code' => 'subscription', 'nvp' => ['productSku' => $transaction->plan],
            ]];
            if ($refused = $this->tabbyRefusal($transaction, $order, $details)) {
                return $refused;
            }
        }

        $response = $this->client()->post('/payment/v1/order', [
            'apiOperation' => 'INITIATE',
            'order' => $order,
            'configuration' => [
                'paymentAction' => 'SALE',
                'locale' => $transaction->locale === 'ar' ? 'ar' : 'en',
                'returnUrl' => $transaction->callbackUrl(),
            ],
        ] + $details + ($tabby ? ['paymentData' => ['type' => 'TABBY', 'data' => ['productType' => 'INSTALLMENTS']]] : []));
        if ($this->rejected($response) || $response->json('resultCode') !== 0) {
            return $this->failed($transaction, ['http' => $response->status(), 'code' => $response->json('resultCode'), 'error' => $response->json('message')]);
        }

        return $this->checkout($transaction, $response->json('result.order.id'), $response->json($tabby ? 'result.paymentData.data.redirectUrl' : 'result.checkoutData.postUrl'));
    }

    /**
     * Who is buying, for Tabby's own approval. https://docs.noonpayments.com/billing/bnpl/direct-tabby
     *
     * @return array{customer: array, billing: array, shipping: array}
     */
    private function tabbyDetails(PaymentTransaction $transaction, array $buyer): array
    {
        $date = fn (CarbonInterface $time) => $time->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $paid = PaymentTransaction::where('company_id', $transaction->company_id)->where('status', 'paid');
        $history = (clone $paid)->latest('id')->limit(10)->get()
            ->map(fn (PaymentTransaction $past) => ['purchaseTime' => $date($past->paid_at ?? $past->created_at), 'amount' => (string) $past->decimalAmount(), 'status' => 'COMPLETE']);
        // Noon refuses an empty history, so a first purchase lists itself.
        if ($history->isEmpty()) {
            $history->push(['purchaseTime' => $date($transaction->created_at), 'amount' => (string) $transaction->decimalAmount(), 'status' => 'NEW']);
        }

        // Noon takes Latin letters only, 2 to 25 in each name.
        $names = explode(' ', Str::squish(preg_replace("/[^A-Za-z0-9\-,.' ]/", '', Str::ascii($transaction->user->name))), 2);
        $first = strlen($names[0]) > 1 ? $names[0] : 'Customer';
        $last = strlen($names[1] ?? '') > 1 ? $names[1] : $first;
        $phone = '+966 '.($buyer['phone'] ?? '');
        $party = [
            'address' => ['street' => $buyer['street'] ?? '', 'city' => $buyer['city'] ?? '', 'country' => 'SA', 'postalCode' => $buyer['postal_code'] ?? ''],
            'contact' => ['firstName' => trim(substr($first, 0, 25)), 'lastName' => trim(substr($last, 0, 25)), 'phone' => $phone, 'mobilePhone' => $phone, 'email' => $transaction->user->email],
        ];

        return [
            'customer' => ['loyaltyLevel' => $paid->count(), 'registeredSince' => $date($transaction->company->created_at), 'orderHistory' => $history->all()],
            'billing' => $party,
            'shipping' => $party,
        ];
    }

    /** Asks whether Tabby takes this buyer and amount. Null means yes. */
    private function tabbyRefusal(PaymentTransaction $transaction, array $order, array $details): ?array
    {
        $response = $this->client()->post('/payment/v1/order', ['apiOperation' => 'CHECK_BNPL_OPTIONS', 'order' => $order] + $details);
        $option = collect($response->json('result.paymentOptions'))->first(fn ($option) => strcasecmp((string) data_get($option, 'type'), 'tabby') === 0);
        if (! $this->rejected($response) && $response->json('resultCode') === 0 && data_get($option, 'data.products.0.isAvailable') === true) {
            return null;
        }
        $reason = (string) (data_get($option, 'error') ?? data_get($option, 'data.products.0.rejectionReason'));
        $failed = $this->failed($transaction, ['http' => $response->status(), 'code' => $response->json('resultCode'), 'error' => $reason ?: $response->json('message')]);
        if ($option) {
            $failed['message'] = __(match (true) {
                str_contains($reason, 'too_high') => 'payments.tabby_too_high',
                str_contains($reason, 'too_low') => 'payments.tabby_too_low',
                default => 'payments.tabby_refused',
            });
        }

        return $failed;
    }

    public function status(PaymentTransaction $transaction): string
    {
        if (! $transaction->gateway_reference) {
            return 'pending';
        }
        $order = $this->order($transaction);
        // Tabby only reserves the money. The payment is complete once we collect it.
        if ($transaction->option === 'tabby' && data_get($order, 'status') === 'AUTHORIZED') {
            $response = $this->client()->post('/payment/v1/order', [
                'apiOperation' => 'CAPTURE',
                'order' => ['id' => data_get($order, 'id')],
                'transaction' => [
                    'amount' => $transaction->decimalAmount(), 'currency' => $transaction->currency, 'finalCapture' => true,
                    // Noon collects once per reference, so checking the payment twice at the same time is safe.
                    'transactionReference' => $transaction->reference,
                ],
            ]);
            if ($response->json('resultCode') !== 0) {
                Log::warning('Payment capture was refused.', ['gateway' => static::CODE, 'payment' => $transaction->reference,
                    'http' => $response->status(), 'code' => $response->json('resultCode'), 'error' => $response->json('message')]);
            }
            $order = $this->order($transaction);
        }

        return match (data_get($order, 'status')) {
            'CAPTURED' => 'paid',
            'CANCELLED', 'FAILED', 'EXPIRED', 'REJECTED', 'REVERSED', 'REFUNDED' => 'failed',
            default => 'pending',
        };
    }

    /** The order as Noon has it now, checked against ours. */
    private function order(PaymentTransaction $transaction): array
    {
        $order = $this->client()->get('/payment/v1/order/'.rawurlencode($transaction->gateway_reference))->throw()->json('result.order');
        if ((string) data_get($order, 'id') !== $transaction->gateway_reference
            || ! $transaction->matches(data_get($order, 'amount'), data_get($order, 'currency'), data_get($order, 'reference'))) {
            throw $this->mismatch();
        }

        return $order;
    }
}
