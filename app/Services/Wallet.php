<?php

namespace App\Services;

use App\Models\Company;
use App\Models\WalletEntry;
use Illuminate\Support\Facades\DB;

class Wallet
{
    /**
     * Adds (or takes, when negative) halalas. The company row is locked, so two changes at once cannot spend the same balance.
     *
     * @return WalletEntry|null null when the balance is too low
     */
    public function change(int $companyId, int $amount, string $reference, ?int $userId, ?string $note = null, ?int $paymentId = null): ?WalletEntry
    {
        return DB::transaction(function () use ($companyId, $amount, $reference, $userId, $note, $paymentId) {
            $company = Company::whereKey($companyId)->lockForUpdate()->firstOrFail();
            if ($repeated = WalletEntry::where('company_id', $companyId)->where('reference', $reference)->first()) {
                return $repeated;
            }
            $balance = $company->wallet_balance + $amount;
            if ($balance < 0) {
                return null;
            }
            $company->update(['wallet_balance' => $balance]);

            return WalletEntry::create(['reference' => $reference, 'company_id' => $companyId, 'user_id' => $userId,
                'payment_transaction_id' => $paymentId, 'amount' => $amount, 'balance_after' => $balance, 'note' => $note]);
        }, 3);
    }
}
