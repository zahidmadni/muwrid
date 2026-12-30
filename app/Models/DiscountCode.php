<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A percentage off one yearly plan payment. Each company can use a code once. */
class DiscountCode extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['percent' => 'integer', 'max_uses' => 'integer', 'expires_on' => 'date', 'active' => 'boolean'];
    }

    public static function normalize(string $code): string
    {
        return Str::upper(trim($code));
    }

    public function payments()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function isExpired(): bool
    {
        return (bool) $this->expires_on?->copy()->endOfDay()->isPast();
    }

    /** Why this company cannot use the code now, or null when it can. */
    public function problem(Company $company): ?string
    {
        if ($this->payments()->where('company_id', $company->id)->where('status', 'paid')->exists()) {
            return __('payments.code_used');
        }
        // Another company on the payment page right now holds its place for 30 minutes.
        $full = $this->max_uses !== null && $this->payments()->where(fn ($query) => $query->where('status', 'paid')
            ->orWhere(fn ($open) => $open->where('status', 'pending')->where('company_id', '!=', $company->id)->where('created_at', '>', now()->subMinutes(30))))
            ->count() >= $this->max_uses;

        return ! $this->active || $this->isExpired() || $full ? __('payments.code_invalid') : null;
    }
}
