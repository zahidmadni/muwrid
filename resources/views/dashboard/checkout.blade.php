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
        <input type="hidden" name="amount" value="{{ $price['amount'] }}">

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
                    <div class="pay-details" data-installments hidden>
                        <label>{{ __('payments.phone') }}
                            <input type="tel" name="phone" dir="ltr" maxlength="20" autocomplete="tel" placeholder="05XXXXXXXX" value="{{ old('phone', auth()->user()->mobile) }}">
                            @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        @if($address !== null)
                            <label>{{ __('payments.street') }}
                                <input name="street" maxlength="60" autocomplete="address-line1" value="{{ old('street', $address['street'] ?? '') }}">
                                @error('street')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label>{{ __('payments.city') }}
                                <input name="city" maxlength="32" autocomplete="address-level2" value="{{ old('city', $address['city'] ?? '') }}">
                                @error('city')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label>{{ __('payments.postal_code') }}
                                <input name="postal_code" dir="ltr" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" autocomplete="postal-code" placeholder="12345" value="{{ old('postal_code', $address['postal_code'] ?? '') }}">
                                @error('postal_code')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                        @endif
                    </div>
                @endif
        </div></section>

        <aside class="panel checkout-summary">
            <div class="panel-heading"><h3>{{ __('payments.summary') }}</h3></div>
            <div class="panel-body">
                <div class="summary-row"><span>{{ __('payments.plan') }}</span><strong>{{ __('payments.plan_line', ['plan' => $plan]) }}</strong></div>
                <div class="discount-code">
                    @if($code)
                        <div class="discount-applied"><span><x-icon name="check" size="16"/><strong><bdi>{{ $code->code }}</bdi></strong> {{ __('payments.code_applied') }}</span><button type="submit" form="discount-form" class="text-link" name="discount_code" value="">{{ __('payments.code_remove') }}</button></div>
                    @else
                        <label for="discount-code">{{ __('payments.code') }}</label>
                        <div class="discount-field"><input id="discount-code" form="discount-form" name="discount_code" dir="ltr" maxlength="30" autocomplete="off" autocapitalize="characters" required value="{{ old('discount_code') }}" @error('discount_code') aria-invalid="true" aria-describedby="discount-error" @enderror><button type="submit" form="discount-form" class="btn btn-light">{{ __('payments.code_apply') }}</button></div>
                    @endif
                    @error('discount_code')<p class="field-error" id="discount-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="summary-row"><span>{{ __('payments.subtotal') }}</span><x-riyal-amount :amount="($price['amount'] - $price['vat'] + $price['discount']) / 100" :decimals="2"/></div>
                <div class="summary-row"><span>{{ __('payments.discount') }}@if($code) ({{ $code->percent }}%)@endif</span><span>@if($price['discount'])− @endif<x-riyal-amount :amount="$price['discount'] / 100" :decimals="2"/></span></div>
                <div class="summary-row"><span>{{ __('payments.invoice_vat', ['percent' => config('subscriptions.vat_percent')]) }}</span><x-riyal-amount :amount="$price['vat'] / 100" :decimals="2"/></div>
                <div class="summary-row total"><span>{{ __('payments.total') }}</span><x-riyal-amount :amount="$price['amount'] / 100" :decimals="2"/></div>
                @if($replaces)<p class="form-hint">{{ __('payments.change_now') }}</p>@endif
                <button class="btn btn-primary btn-block" type="submit" @disabled(! $selected)>{{ __('payments.pay') }} <x-riyal-amount :amount="$price['amount'] / 100" :decimals="2"/></button>
            </div>
        </aside>
    </form>
    <form id="discount-form" method="POST" action="{{ route('subscription.discount') }}">@csrf</form>
@if($canRecharge)@include('dashboard.recharge-dialog', ['amount' => max(0, $price['amount'] - $company->wallet_balance), 'plan' => $key])@endif
@endsection
