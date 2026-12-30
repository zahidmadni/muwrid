@once
    @push('scripts')<script src="{{ asset('js/share-link.js') }}?v={{ filemtime(public_path('js/share-link.js')) }}" defer></script><x-success-toast template />@endpush
@endonce
@forelse($invoices as $invoice)
    <div class="wallet-entry">
        <div>
            <strong>{{ $invoice->title() }}</strong>
            <small><bdi>{{ $invoice->number() }}</bdi> · {{ $invoice->issued_at->translatedFormat('d M Y') }} · {{ __('payments.invoice_method.'.$invoice->details['option']) }}</small>
        </div>
        <div class="invoice-side">
            <x-riyal-amount :amount="$invoice->amount / 100" :decimals="2"/>
            <a class="btn btn-light recharge-open" href="{{ $url($invoice) }}" target="_blank" rel="noopener" aria-label="{{ __('payments.invoice_view') }} {{ $invoice->number() }}"><x-icon name="file" size="16"/>{{ __('payments.invoice_view') }}</a>
            <button type="button" class="btn btn-light recharge-open" data-share-link="{{ $invoice->shareUrl() }}" data-copied="{{ __('payments.invoice_shared', ['days' => \App\Models\Invoice::SHARE_DAYS]) }}" aria-label="{{ __('payments.invoice_share') }} {{ $invoice->number() }}"><x-icon name="copy" size="16"/>{{ __('payments.invoice_share') }}</button>
        </div>
    </div>
@empty
    <p class="muted">{{ __('payments.invoice_empty') }}</p>
@endforelse
