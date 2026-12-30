{{-- $amount: suggested halalas. $plan: the plan whose checkout to return to, or null. --}}
@php
    $limits = config('subscriptions.recharge');
    $suggested = min(max($amount, $limits['min'] * 100), $limits['max'] * 100) / 100;
@endphp
<dialog id="recharge-dialog" class="recharge-dialog" aria-labelledby="recharge-title" @if($errors->recharge->any() || request()->boolean('recharge')) data-dialog-auto-open @endif>
    <div class="dialog-heading">
        <h2 id="recharge-title">{{ __('payments.recharge') }}</h2>
        <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('payments.close') }}"><x-icon name="close"/></button>
    </div>
    <p>{{ __('payments.recharge_text') }}</p>
    <form method="POST" action="{{ route('subscription.recharge') }}" class="form-stack" data-busy-label="{{ __('payments.opening') }}">
        @csrf
        @if($plan)<input type="hidden" name="plan" value="{{ $plan }}">@endif
        <label>{{ __('payments.amount') }} ({{ __('payments.sar') }})
            <input type="number" name="amount" dir="ltr" inputmode="decimal" min="{{ $limits['min'] }}" max="{{ $limits['max'] }}" step="0.01" required value="{{ old('amount', number_format($suggested, 2, '.', '')) }}">
            <small>{{ __('payments.recharge_limits', ['min' => number_format($limits['min']), 'max' => number_format($limits['max'])]) }}</small>
            @foreach($errors->recharge->all() as $error)<span class="field-error" role="alert">{{ $error }}</span>@endforeach
        </label>
        <div class="recharge-pay"><span>{{ __('payments.card') }}</span>@include('dashboard.card-logos')</div>
        <button class="btn btn-primary btn-block">{{ __('payments.recharge_pay') }}</button>
    </form>
</dialog>
