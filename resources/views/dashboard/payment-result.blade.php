<div class="alert {{ $payment->status === 'failed' ? 'alert-error' : 'alert-success' }}" role="status">
    <x-icon :name="['paid' => 'check', 'failed' => 'close'][$payment->status] ?? 'clock'"/>
    <span>{{ __('payments.'.($payment->purpose === 'wallet' ? 'recharge_' : 'result_').$payment->status) }}
        @if($retry ?? false)<a class="text-link" href="{{ route('subscription.show', ['plan' => $payment->plan]) }}">{{ __('payments.try_again') }}</a>@endif
        @if($payment->invoice && auth()->user()->can('manage subscription'))<a class="text-link" href="{{ route('subscription.invoice', ['invoice' => $payment->invoice->id]) }}" target="_blank" rel="noopener">{{ __('payments.invoice_view') }}</a>@endif</span>
</div>
