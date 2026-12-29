<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;

interface PaymentInterface
{
    /** Whether this gateway's keys are set. */
    public function isConfigured(): bool;

    /** Whether this gateway's code can open the page for card, tabby or tamara. */
    public function supports(string $option): bool;

    /**
     * Open a hosted checkout. An exception means the outcome is unknown, so the payment stays pending.
     *
     * @param  string|null  $phone  Saudi mobile without the country code, needed for installments
     * @return array{status: 'pending'|'failed', redirect_url?: string, message?: string}
     */
    public function pay(PaymentTransaction $transaction, ?string $phone = null): array;

    /** Ask the gateway itself for the result: paid, failed or pending. */
    public function status(PaymentTransaction $transaction): string;
}
