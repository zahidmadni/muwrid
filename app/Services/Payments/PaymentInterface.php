<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;

interface PaymentInterface
{
    /** Whether this gateway's keys are set. */
    public function isConfigured(): bool;

    /** Whether this gateway's code can open the page for card, tabby or tamara. */
    public function supports(string $option): bool;

    /** Whether installments also need the buyer's billing address. */
    public function needsAddress(): bool;

    /**
     * Open a hosted checkout. An exception means the outcome is unknown, so the payment stays pending.
     *
     * @param  array{phone?: string, street?: string, city?: string, postal_code?: string}  $buyer  needed for installments; the phone is a Saudi mobile without the country code
     * @return array{status: 'pending'|'failed', redirect_url?: string, message?: string}
     */
    public function pay(PaymentTransaction $transaction, array $buyer = []): array;

    /** Ask the gateway itself for the result: paid, failed or pending. */
    public function status(PaymentTransaction $transaction): string;
}
