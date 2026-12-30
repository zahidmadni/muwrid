<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

abstract class BasePayment implements PaymentInterface
{
    protected const CODE = '';

    protected const REQUIRED = [];

    public function isConfigured(): bool
    {
        foreach (['base_url', ...static::REQUIRED] as $key) {
            if (blank($this->config($key))) {
                return false;
            }
        }

        return true;
    }

    public function supports(string $option): bool
    {
        return $option === 'card';
    }

    public function needsAddress(): bool
    {
        return false;
    }

    protected function config(string $key): mixed
    {
       // dd(config('services.payment.'.static::CODE.'.'.$key));
        return config('services.payment.'.static::CODE.'.'.$key);
    }

    protected function client(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException(static::CODE.' credentials are not configured.');
        }

        return Http::baseUrl(rtrim($this->config('base_url'), '/'))
            ->acceptJson()->asJson()->withoutRedirecting()->connectTimeout(10)->timeout(45);
    }

    /** A rejected request opened no checkout. A server error may have, so it throws. */
    protected function rejected(Response $response): bool
    {
        if ($response->serverError() || $response->status() === 429) {
            $response->throw();
        }

        return ! $response->successful();
    }

    /** @param  array<string, mixed>  $reason  Codes and messages only, never keys or customer details. */
    protected function failed(PaymentTransaction $transaction, array $reason): array
    {
        Log::warning('Payment checkout was refused.', ['gateway' => static::CODE, 'payment' => $transaction->reference] + $reason);

        return ['status' => 'failed', 'message' => __('payments.checkout_failed')];
    }

    protected function checkout(PaymentTransaction $transaction, mixed $gatewayReference, mixed $url): array
    {
        if (! is_scalar($gatewayReference) || (string) $gatewayReference === '' || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException(static::CODE.' returned an incomplete checkout.');
        }
        $transaction->update(['gateway_reference' => (string) $gatewayReference, 'redirect_url' => $url]);

        return ['status' => 'pending', 'redirect_url' => $url];
    }

    protected function mismatch(): RuntimeException
    {
        return new RuntimeException(static::CODE.' returned a payment that does not match the stored one.');
    }
}
