<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One change to a company's wallet. Entries are never edited; a mistake is corrected with another entry. */
class WalletEntry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'balance_after' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function title(): string
    {
        return match (true) {
            ! $this->payment => __($this->amount > 0 ? 'payments.wallet_added' : 'payments.wallet_removed'),
            $this->amount > 0 => __('payments.wallet_recharged'),
            default => __('payments.wallet_paid_for', ['plan' => PricingPlan::label($this->payment->plan)]),
        };
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }
}
