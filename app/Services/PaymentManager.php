<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Services\Payments\GeideaPayment;
use App\Services\Payments\NoonPayment;
use App\Services\Payments\PaymentInterface;
use App\Services\Payments\TapPayment;
use InvalidArgumentException;

class PaymentManager
{
    /** The gateway chosen in the payment_methods table, or null when it is missing or has no keys yet. */
    public function defaultMethod(): ?string
    {
        $method = PaymentMethod::defaultCode();

        return $method && $this->driver($method)->isConfigured() ? $method : null;
    }

    public function driver(string $method): PaymentInterface
    {
        return match ($method) {
            'tap' => app(TapPayment::class),
            'noon' => app(NoonPayment::class),
            'geidea' => app(GeideaPayment::class),
            default => throw new InvalidArgumentException("Unsupported payment method: {$method}"),
        };
    }
}
