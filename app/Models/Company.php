<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'subscription_ends_at' => 'datetime', 'cancel_at_period_end' => 'boolean', 'access_granted_until' => 'datetime', 'is_suspended' => 'boolean', 'wallet_balance' => 'integer'];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function walletEntries()
    {
        return $this->hasMany(WalletEntry::class);
    }

    public function pricingPlan()
    {
        return $this->belongsTo(PricingPlan::class, 'plan', 'code');
    }

    public function onTrial(): bool
    {
        return ! $this->is_suspended && $this->trial_ends_at->isFuture() && ! $this->stripe_subscription_id;
    }

    public function hasAccess(): bool
    {
        return ! $this->is_suspended && ($this->access_granted_until?->isFuture() || $this->onTrial() || (in_array($this->subscription_status, ['active', 'trialing']) && $this->subscription_ends_at?->isFuture()));
    }

    public function trialDaysRemaining(): int
    {
        return max(0, (int) ceil(now()->diffInSeconds($this->trial_ends_at, false) / 86400));
    }

    public function statusLabel(): string
    {
        if ($this->is_suspended) {
            return 'Suspended';
        }
        if ($this->access_granted_until?->isFuture() || ($this->subscription_status === 'active' && $this->subscription_ends_at?->isFuture())) {
            return 'Active';
        }

        return $this->onTrial() ? 'Free trial' : ($this->hasAccess() ? 'Active' : 'Subscription required');
    }
}
