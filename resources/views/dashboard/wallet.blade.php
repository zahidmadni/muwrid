@extends('layouts.app')
@section('title', __('payments.wallet'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/subscription.css') }}?v={{ filemtime(public_path('css/subscription.css')) }}">
@endpush
@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">{{ __('payments.billing') }}</span>
        <h2>{{ __('payments.wallet') }}<span class="green">.</span></h2>
        <p>{{ __('payments.wallet_page_text') }}</p>
    </div>
    @if($canRecharge)<button type="button" class="btn btn-primary" data-dialog-open="recharge-dialog"><x-icon name="plus" size="17"/>{{ __('payments.recharge') }}</button>@endif
</div>
@if($payment)@include('dashboard.payment-result')@endif
<div class="wallet-stats">
    @foreach([['wallet_balance', 'wallet', $company->wallet_balance], ['wallet_total_in', 'plus', $in], ['wallet_total_out', 'file', $out]] as [$label, $icon, $amount])
        <section class="stat-card">
            <div class="flex-between"><span class="stat-label">{{ __('payments.'.$label) }}</span><span class="stat-icon mint"><x-icon :name="$icon"/></span></div>
            <div class="stat-value"><x-riyal-amount :amount="$amount / 100" :decimals="2"/></div>
        </section>
    @endforeach
</div>
<section class="panel">
    <div class="panel-heading wallet-heading">
        <h3>{{ __('payments.wallet_transactions') }}</h3>
        <nav class="wallet-filter" aria-label="{{ __('payments.wallet_transactions') }}">
            @foreach(['all' => null, 'in' => 'in', 'out' => 'out'] as $label => $value)
                <a @class(['btn', 'recharge-open', 'btn-primary' => $type === $value, 'btn-light' => $type !== $value]) href="{{ route('wallet', array_filter(['type' => $value])) }}" @if($type === $value) aria-current="page" @endif>{{ __('payments.wallet_filter_'.$label) }}</a>
            @endforeach
        </nav>
    </div>
    <div class="panel-body wallet-entries">
        @include('dashboard.wallet-entries', ['invoiceLinks' => true])
        {{ $entries->links() }}
    </div>
</section>
@if($canRecharge)@include('dashboard.recharge-dialog', ['amount' => 10000, 'plan' => null])@endif
@endsection
