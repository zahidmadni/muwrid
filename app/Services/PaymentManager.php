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

    /** What a customer can pay with on the default gateway. @return array{card: bool, tabby: bool, tamara: bool} */
    public function options(): array
    {
        $code = $this->defaultMethod();
        $method = $code ? PaymentMethod::where('code', $code)->first() : null;

        return [
            'card' => (bool) $method,
            'tabby' => $method?->tabby && $this->driver($code)->supports('tabby'),
            'tamara' => $method?->tamara && $this->driver($code)->supports('tamara'),
        ];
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
