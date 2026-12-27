<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;

interface PaymentInterface
{
    /** Whether this gateway's keys are set. */
    public function isConfigured(): bool;

    /**
     * Open a hosted checkout. An exception means the outcome is unknown, so the payment stays pending.
     *
     * @return array{status: 'pending'|'failed', redirect_url?: string, message?: string}
     */
    public function pay(PaymentTransaction $transaction): array;

    /** Ask the gateway itself for the result: paid, failed or pending. */
    public function status(PaymentTransaction $transaction): string;
}
