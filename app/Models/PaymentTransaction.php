<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['callback_token'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'vat' => 'integer', 'discount' => 'integer', 'paid_at' => 'datetime', 'last_checked_at' => 'datetime'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function discountCode()
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /** The amount in riyals, as the gateways expect it. */
    public function decimalAmount(): float
    {
        return round($this->amount / 100, 2);
    }

    /** What the customer sees on the gateway's page. */
    public function description(?string $locale = null): string
    {
        return $this->purpose === 'wallet'
            ? __('payments.recharge_description', ['app' => config('app.name')], $locale)
            : __('payments.description', ['app' => config('app.name'), 'plan' => PricingPlan::label($this->plan, $locale)], $locale);
    }

    public function matches(mixed $amount, mixed $currency, mixed $reference): bool
    {
        return is_numeric($amount) && (int) round((float) $amount * 100) === $this->amount
            && $currency === $this->currency && $reference === $this->reference;
    }

    public function callbackUrl(bool $notification = false): string
    {
        return route($notification ? 'payments.notify' : 'payments.return', ['reference' => $this->reference, 'token' => $this->callback_token]);
    }
}
