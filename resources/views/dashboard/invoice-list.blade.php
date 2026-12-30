@forelse($invoices as $invoice)
    <div class="wallet-entry">
        <div>
            <strong>{{ $invoice->title() }}</strong>
            <small><bdi>{{ $invoice->number() }}</bdi> · {{ $invoice->issued_at->translatedFormat('d M Y') }} · {{ __('payments.invoice_method.'.$invoice->details['option']) }}</small>
        </div>
        <div class="invoice-side">
            <x-riyal-amount :amount="$invoice->amount / 100" :decimals="2"/>
            <a class="btn btn-light recharge-open" href="{{ $url($invoice) }}" target="_blank" rel="noopener" aria-label="{{ __('payments.invoice_view') }} {{ $invoice->number() }}"><x-icon name="file" size="16"/>{{ __('payments.invoice_view') }}</a>
        </div>
    </div>
@empty
    <p class="muted">{{ __('payments.invoice_empty') }}</p>
@endforelse
