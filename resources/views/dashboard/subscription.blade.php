@extends('layouts.app')
@section('title', __('dashboard.subscription'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/subscription.css') }}?v={{ filemtime(public_path('css/subscription.css')) }}">
@endpush
@section('content')
@php
    $company = auth()->user()->company;
    $canPay = auth()->user()->can('manage subscription');
    $granted = $company->access_granted_until?->isFuture();
    $paid = $checkout->isPaid($company);
    $anyFeatured = collect($plans)->contains('featured', true);
@endphp
<div class="page-heading">
    <div>
        <span class="eyebrow">{{ __('dashboard.a_plan_for_what_s_next') }}</span>
        <h2>{{ __('payments.choose_title') }}<span class="green">.</span></h2>
        <p>{{ $direct ? __('dashboard.monthly_billing_in_saudi_riyals_cancel_through_your_billing_portal') : __('payments.yearly_terms') }}</p>
    </div>
    <span class="pill {{ $company->hasAccess() ? 'approved' : 'rejected' }}"><span class="pill-dot"></span>{{ __($company->statusLabel()) }}</span>
</div>
    @if($payment)
        @include('dashboard.payment-result', ['retry' => $payment->status === 'failed' && $payment->purpose === 'subscription' && $canPay && ! $direct])
    @endif
    @if(request('checkout') === 'success')
        <div class="alert alert-success"><x-icon name="clock"/><span>{{ __('dashboard.your_checkout_has_returned_subscription_access_will_update_once_the_payment_provider_confirms_it') }}</span></div>
    @endif

    <div @class(['sub-top' => $canPay])>
        <section class="subscription-banner">
            <span class="stat-icon"><x-icon name="spark" size="26"/></span>
            <div>
            <h2>{{ __($company->is_suspended?'Your workspace is paused.':($company->onTrial()?'Your next chapter is on us.':($company->hasAccess()?'Your workspace is ready to grow.':'Let’s get your workspace moving again.'))) }}</h2>
            <p>
                @if($company->is_suspended){{ __('dashboard.your_workspace_has_been_suspended_contact_the_platform_administrator_to_restore_access') }}
                @elseif($granted && ! $paid){{ __('payments.active_until', ['plan' => \App\Models\PricingPlan::label($company->plan), 'date' => $company->access_granted_until->translatedFormat('d M Y')]) }}
                @elseif($company->onTrial()){{ __('dashboard.you_have') }} <strong>{{ __('dashboard.value1_days', ['value1' => $company->trialDaysRemaining()]) }}</strong> {{ __('dashboard.remaining_your_free_trial_ends_value1_no_card_required', ['value1' => $company->trial_ends_at->translatedFormat('d M Y')]) }}
                @elseif($company->hasAccess()){{ __('dashboard.your_plan_plan_is_status', ['plan' => \App\Models\PricingPlan::label($company->plan), 'status' => \App\Support\UiText::status($company->subscription_status)]) }}
                    {{ __($company->cancel_at_period_end?'Access ends':'Current period ends') }} {{ $company->subscription_ends_at?->translatedFormat('d M Y') }}.
                @else{{ __('dashboard.your_free_trial_or_subscription_has_ended_choose_a_plan_to_restore_access_your_workspace_data_is_preserved') }}
                @endif
            </p>
            </div>
            @if(! $company->is_suspended && $company->onTrial())
                <div class="trial-days"><strong>{{ $company->trialDaysRemaining() }}</strong>{{ __('payments.days_left') }}</div>
            @elseif($paid)
                <div class="trial-days"><strong>{{ max(0, (int) ceil(now()->diffInDays($company->subscription_ends_at))) }}</strong>{{ __('payments.days_left') }}</div>
            @endif
        </section>
        @if($canPay)
            <section class="stat-card">
                <div class="flex-between"><span class="stat-label">{{ __('payments.wallet_balance') }}</span><span class="stat-icon mint"><x-icon name="wallet"/></span></div>
                <div class="stat-value"><x-riyal-amount :amount="$company->wallet_balance / 100" :decimals="2"/></div>
                <div class="flex-between"><a class="text-link" href="{{ route('wallet') }}">{{ __('payments.wallet_history_link') }}</a>@if($canRecharge)<button type="button" class="btn btn-light recharge-open" data-dialog-open="recharge-dialog"><x-icon name="plus" size="16"/>{{ __('payments.recharge') }}</button>@endif</div>
            </section>
        @endif
    </div>

    <div class="pricing-grid sub-plans">
        @foreach($plans as $key => $plan)
            @php
                $free = $plan['price'] === 0 && ! $plan['from'];
                $current = $company->plan === $key && ($paid || $free);
                $button = $plan['featured'] || ! $anyFeatured ? 'btn-primary' : 'btn-light';
                $locked = ! $direct && ! $free && ! $plan['from'] && ! $checkout->canBuy($company, $key);
            @endphp
            <section @class(['panel', 'pricing-card', 'featured' => $plan['featured']])>
                <div class="sub-plan-head">
                    <span class="stat-icon {{ $plan['featured'] ? 'mint' : 'blue' }}"><x-icon :name="$plan['featured'] ? 'spark' : 'leaf'" size="22"/></span>
                    @if($current)<span class="pill approved">{{ __('payments.current_plan') }}</span>
                    @elseif($plan['featured'])<span class="pill approved">{{ __('payments.recommended') }}</span>@endif
                </div>
                <h3>{{ $plan['name'] }}</h3>
                <p>{{ $plan['description'] }}</p>
                <div class="plan-price">@if($free){{ __('payments.free') }}@else @if($plan['from'])<span>{{ __('payments.price_from') }}</span>@endif<x-riyal-amount :amount="$plan['price']"/><span>{{ __('payments.per_year_with_vat') }}</span>@endif</div>
                <div class="plan-features">@foreach($plan['features'] as $feature)<div><x-icon name="check" size="16"/>{{ $feature }}</div>@endforeach</div>
                @if(! $canPay)
                    <p class="form-hint">{{ __('dashboard.ask_your_workspace_owner_to_manage_your_subscription') }}</p>
                @elseif($free)
                    <span class="btn btn-light btn-block sub-locked">{{ __('payments.free_hint') }}</span>
                @elseif($plan['from'])
                    <a class="btn btn-light btn-block" href="{{ route('contact', ['package' => $key]) }}#mawrid-inquiry-slot">{{ $plan['action'] }}<x-icon name="arrow" size="17"/></a>
                @elseif($locked)
                    <span class="btn btn-light btn-block sub-locked">{{ __('payments.one_step_locked', ['date' => $company->subscription_ends_at->translatedFormat('d M Y')]) }}</span>
                @elseif($direct || $company->is_suspended)
                    <form method="POST" action="{{ route('subscription.checkout') }}" data-busy-label="{{ __('payments.opening') }}">@csrf<input type="hidden" name="plan" value="{{ $key }}">
                        <button class="btn {{ $button }} btn-block" @disabled($company->is_suspended)>{{ $company->stripe_subscription_id && $company->hasAccess() ? __('dashboard.manage_plan') : $plan['action'] }}</button></form>
                @else
                    <a class="btn {{ $button }} btn-block" href="{{ route('subscription.show', ['plan' => $key]) }}">{{ $current ? __('payments.extend') : $plan['action'] }}<x-icon name="arrow" size="17"/></a>
                @endif
            </section>
        @endforeach
    </div>

    @if($canPay)
        @if($company->stripe_customer_id)
            <section class="panel billing-portal"><div><h3>{{ __('dashboard.your_billing_in_your_hands') }}</h3><p>{{ __('dashboard.update_payment_methods_view_invoices_or_cancel_your_plan_securely') }}</p></div><form method="POST" action="{{ route('subscription.portal') }}">@csrf<button class="btn btn-light">{{ __('dashboard.open_billing_portal') }} <x-icon name="arrow" size="16"/></button></form></section>
        @endif
    @endif

    <div class="billing-faq">
        <div><x-icon name="shield"/><h3>{{ __('dashboard.no_surprises') }}</h3><p>{{ __('dashboard.your_free_trial_never_charges_you_automatically_subscribe_only_when_you_re_ready') }}</p></div>
        <div><x-icon name="users"/><h3>{{ __('dashboard.made_for_your_team') }}</h3><p>{{ __('dashboard.your_subscription_belongs_to_your_workspace_everyone_on_your_team_shares_access') }}</p></div>
        <div><x-icon name="lock"/><h3>{{ __('dashboard.your_data_stays_yours') }}</h3><p>{{ __('dashboard.when_your_trial_ends_your_data_stays_safe_choose_a_plan_to_continue_where_you_left_off') }}</p></div>
    </div>
@if($canPay && $canRecharge)@include('dashboard.recharge-dialog', ['amount' => 10000, 'plan' => null])@endif
@endsection
