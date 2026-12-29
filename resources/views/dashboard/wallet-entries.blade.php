@forelse($entries as $entry)
    <div class="wallet-entry">
        <div>
            <strong>{{ $entry->payment ? ($entry->amount > 0 ? __('payments.wallet_recharged') : __('payments.wallet_paid', ['plan' => __(ucfirst($entry->payment->plan))])) : __($entry->amount > 0 ? 'payments.wallet_added' : 'payments.wallet_removed') }}</strong>
            <small>{{ $entry->created_at->translatedFormat('d M Y, H:i') }}@if($entry->note) · {{ $entry->note }}@endif</small>
        </div>
        <div class="wallet-entry-amount">
            <span @class(['plus' => $entry->amount > 0]) dir="ltr">{{ $entry->amount > 0 ? '+' : '−' }} <x-riyal-amount :amount="abs($entry->amount) / 100" :decimals="2"/></span>
            <small>{{ __('payments.balance_after') }} <x-riyal-amount :amount="$entry->balance_after / 100" :decimals="2"/></small>
        </div>
    </div>
@empty
    <p class="muted">{{ __('payments.wallet_empty') }}</p>
@endforelse
