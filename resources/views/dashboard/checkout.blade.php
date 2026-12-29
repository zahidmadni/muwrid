@extends('layouts.app')
@section('title', __('payments.checkout'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/subscription.css') }}?v={{ filemtime(public_path('css/subscription.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/checkout.js') }}?v={{ filemtime(public_path('js/checkout.js')) }}" defer></script>
@endpush
@section('content')
@php
    $installments = $options['tabby'] || $options['tamara'];
    $available = array_keys(array_filter(['card' => $options['card'], 'wallet' => $walletEnough, 'tabby' => $options['tabby'], 'tamara' => $options['tamara']]));
    $recharged = $payment?->purpose === 'wallet' && $payment->status === 'paid' ? 'wallet' : null;
    $selected = in_array(old('method', $recharged), $available, true) ? old('method', $recharged) : ($available[0] ?? null);
    $replaces = $company->subscription_status === 'active' && $company->subscription_ends_at?->isFuture() && $company->plan !== $key;
@endphp
<div class="page-heading">
    <div>
        <span class="eyebrow">{{ __('payments.checkout') }}</span>
        <h2>{{ __('payments.checkout_title') }}<span class="green">.</span></h2>
        <p>{{ __('payments.checkout_text') }}</p>
    </div>
    <a href="{{ route('subscription') }}" class="btn btn-light">{{ __('payments.back_to_plans') }}</a>
</div>
    @if($payment)@include('dashboard.payment-result')@endif

    <form class="checkout-grid" method="POST" action="{{ route('subscription.checkout') }}" data-busy-label="{{ __('payments.opening') }}"
        data-opening="{{ __('payments.opening') }}" data-processing="{{ __('payments.processing') }}" data-checkout>
        @csrf
        <input type="hidden" name="plan" value="{{ $key }}">
        <input type="hidden" name="reference" value="{{ $reference }}">

        <section class="panel">
            <div class="panel-heading"><h3 id="pay-with">{{ __('payments.pay_with') }}</h3></div>
            <div class="panel-body pay-methods" role="radiogroup" aria-labelledby="pay-with">

            <label @class(['pay-method', 'off' => ! $walletEnough])>
                <input type="radio" name="method" value="wallet" @checked($selected === 'wallet') @disabled(! $walletEnough)>
                <span class="stat-icon mint"><x-icon name="wallet" size="20"/></span>
                <span class="pay-method-text"><strong>{{ __('payments.wallet') }}</strong>
                    <small>@if($walletEnough){{ __('payments.wallet_hint') }}@else{{ __('payments.wallet_short', ['amount' => \Illuminate\Support\Number::format(($price['amount'] - $company->wallet_balance) / 100, 2).' '.__('payments.sar')]) }}@endif</small></span>
                <span class="pay-method-side"><small>{{ __('payments.balance_after') }}</small><x-riyal-amount :amount="$company->wallet_balance / 100" :decimals="2"/></span>
                @if($canRecharge && ! $walletEnough)<button type="button" class="btn btn-light recharge-open" data-dialog-open="recharge-dialog"><x-icon name="plus" size="16"/>{{ __('payments.recharge') }}</button>@endif
            </label>

            <label @class(['pay-method', 'off' => ! $options['card']])>
                <input type="radio" name="method" value="card" @checked($selected === 'card') @disabled(! $options['card'])>
                <span class="stat-icon mint"><x-icon name="card" size="20"/></span>
                <span class="pay-method-text"><strong>{{ __('payments.card') }}</strong><small>{{ __('payments.card_hint') }}</small></span>
                @include('dashboard.card-logos')
                @unless($options['card'])<span class="pill neutral">{{ __('payments.not_available') }}</span>@endunless
            </label>

                <div class="pay-providers">
                    @foreach(['tabby', 'tamara'] as $provider)
                        <label @class(['pay-provider', $provider, 'off' => ! $options[$provider]])>
                            <input type="radio" name="method" value="{{ $provider }}" @checked($selected === $provider) @disabled(! $options[$provider])>
                            <img class="pay-badge {{ $provider }}" src="{{ asset('images/payments/'.($provider === 'tabby' ? 'tabby.png' : 'tamara-badge-'.(app()->isLocale('ar') ? 'ar' : 'en').'.png')) }}" alt="{{ __('payments.'.$provider) }} ({{ __('payments.installments') }})" width="{{ $provider === 'tabby' ? 72 : 90 }}" height="28">
                            @unless($options[$provider])<span class="pill neutral">{{ __('payments.coming_soon') }}</span>@endunless
                        </label>
                    @endforeach
                </div>
                @if($installments)
                    <label class="pay-phone" data-phone hidden>{{ __('payments.phone') }}
                        <input type="tel" name="phone" dir="ltr" maxlength="20" autocomplete="tel" placeholder="05XXXXXXXX" value="{{ old('phone', auth()->user()->mobile) }}">
                        @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                @endif
        </div></section>

        <aside class="panel checkout-summary">
            <div class="panel-heading"><h3>{{ __('payments.summary') }}</h3></div>
            <div class="panel-body">
                <div class="summary-row"><span>{{ __('payments.plan') }}</span><strong>{{ __('payments.plan_line', ['plan' => __($plan['name'])]) }}</strong></div>
                <div class="summary-row"><span>{{ __('payments.from') }}</span><strong>{{ $start->translatedFormat('d M Y') }}</strong></div>
                <div class="summary-row"><span>{{ __('payments.until') }}</span><strong>{{ $end->translatedFormat('d M Y') }}</strong></div>
                <div class="summary-row"><span>{{ __('payments.subtotal') }}</span><x-riyal-amount :amount="($price['amount'] - $price['vat']) / 100" :decimals="2"/></div>
                <div class="summary-row"><span>{{ __('payments.vat_line', ['percent' => config('subscriptions.vat_percent')]) }}</span><x-riyal-amount :amount="$price['vat'] / 100" :decimals="2"/></div>
                <div class="summary-row total"><span>{{ __('payments.total') }}</span><x-riyal-amount :amount="$price['amount'] / 100" :decimals="2"/></div>
                @if($replaces)<p class="form-hint">{{ __('payments.change_now') }}</p>@endif
                <button class="btn btn-primary btn-block" type="submit" @disabled(! $selected)>{{ __('payments.pay') }} <x-riyal-amount :amount="$price['amount'] / 100" :decimals="2"/></button>
                <p class="form-hint pay-small"><x-icon name="lock" size="15"/>{{ __('payments.secure') }}</p>
                <p class="form-hint pay-small"><x-icon name="calendar" size="15"/>{{ __('payments.no_renew') }}</p>
            </div>
        </aside>
    </form>
@if($canRecharge)@include('dashboard.recharge-dialog', ['amount' => max(0, $price['amount'] - $company->wallet_balance), 'plan' => $key])@endif
@endsection
