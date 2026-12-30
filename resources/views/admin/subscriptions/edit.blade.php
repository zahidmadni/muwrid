@extends('layouts.admin')
@section('title', __('dashboard.manage_subscription'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.subscriptions.index') }}" class="text-link">{{ __('dashboard.all_subscriptions') }}</a><h2>{{ $company->name }}</h2><p>{{ __('dashboard.manage_this_company_s_subscription_access_and_account_details') }}</p></div><span class="pill {{ $company->hasAccess()?'approved':'rejected' }}">{{ __($company->statusLabel()) }}</span></div>
<div class="admin-form-grid">
<div class="admin-form-aside">
@include('admin.subscriptions.actions')
@can('admin.subscriptions')
<section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.workspace_access') }}</h3><form method="POST" action="{{ route('admin.subscriptions.update',$company) }}" class="form-stack">@csrf @method('PATCH')<label>{{ __('dashboard.company_name') }}<input name="name" value="{{ old('name',$company->name) }}" required maxlength="150"></label><input type="hidden" name="plan" value="{{ $company->plan }}"><div class="form-grid"><label>{{ __('dashboard.trial_ends_at_utc') }}<input type="datetime-local" name="trial_ends_at" value="{{ old('trial_ends_at',$company->trial_ends_at->format('Y-m-d\TH:i')) }}" required></label><label>{{ __('dashboard.complimentary_access_until_utc') }}<input type="datetime-local" name="access_granted_until" value="{{ old('access_granted_until',$company->access_granted_until?->format('Y-m-d\TH:i')) }}"><small>{{ __('dashboard.leave_empty_to_remove_a_complimentary_grant') }}</small></label></div><input type="hidden" name="is_suspended" value="0"><label class="checkbox-label"><input type="checkbox" name="is_suspended" value="1" @checked(old('is_suspended',$company->is_suspended))> {{ __('dashboard.suspend_procurement_access_for_this_company') }}</label><label>{{ __('dashboard.reason_for_this_change') }}<textarea name="reason" required minlength="5" maxlength="500" placeholder="{{ __('dashboard.record_why_access_or_subscription_settings_are_changing') }}">{{ old('reason') }}</textarea><small>{{ __('dashboard.recorded_in_administrative_activity') }}</small></label><button class="btn btn-primary">{{ __('dashboard.save_workspace_settings') }} <x-icon name="check" size="17"/></button></form></section>
@endcan
@can('admin.subscriptions')
<section class="panel panel-body" id="wallet">
    <h3 class="admin-form-title">{{ __('payments.wallet') }}</h3>
    <div class="detail-list"><div><span>{{ __('payments.wallet_balance') }}</span><strong><x-riyal-amount :amount="$company->wallet_balance / 100" :decimals="2"/></strong></div></div>
    <p class="form-hint">{{ __('payments.wallet_admin_hint') }}</p>
    <form method="POST" action="{{ route('admin.subscriptions.wallet', $company) }}" class="form-stack">@csrf
        <input type="hidden" name="wallet_reference" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="form-grid">
            <label>{{ __('payments.wallet_save') }}<select name="wallet_direction"><option value="add">{{ __('payments.wallet_add') }}</option><option value="remove" @selected(old('wallet_direction') === 'remove')>{{ __('payments.wallet_remove') }}</option></select></label>
            <label>{{ __('payments.amount') }} ({{ __('payments.sar') }})<input type="number" name="wallet_amount" min="0.01" max="1000000" step="0.01" value="{{ old('wallet_amount') }}" required></label>
        </div>
        <label>{{ __('payments.wallet_note') }}<input name="wallet_note" minlength="3" maxlength="255" value="{{ old('wallet_note') }}" required><small>{{ __('payments.wallet_note_hint') }}</small></label>
        @foreach($errors->wallet->all() as $error)<p class="field-error" role="alert">{{ $error }}</p>@endforeach
        <button class="btn btn-primary">{{ __('payments.wallet_save') }} <x-icon name="check" size="17"/></button>
    </form>
    <h3 class="admin-form-title" style="margin-top:24px">{{ __('payments.wallet_history') }}</h3>
    @include('dashboard.wallet-entries', ['entries' => $walletEntries])
</section>
@endcan
@push('styles')<link rel="stylesheet" href="{{ asset('css/subscription.css') }}?v={{ filemtime(public_path('css/subscription.css')) }}">@endpush
<section class="panel panel-body" id="invoices">
    <h3 class="admin-form-title">{{ __('payments.invoices') }}</h3>
    @if($invoices->isEmpty())<p class="muted">{{ __('payments.invoice_none') }}</p>
    @else @include('dashboard.invoice-list', ['url' => fn ($invoice) => route('admin.subscriptions.invoice', [$company, $invoice])])
    {{ $invoices->fragment('invoices')->links() }}@endif
</section>
</div>
<div class="admin-form-aside">
<div class="panel panel-body">@include('admin.subscriptions.history')</div><section class="panel panel-body"><h3 class="admin-form-title">{{ __('dashboard.billing_overview') }}</h3><div class="detail-list"><div><span>{{ __('dashboard.payment_provider') }}</span><strong>{{ __($company->stripe_subscription_id?'Stripe recurring subscription':'No connected subscription') }}</strong></div><div><span>{{ __('dashboard.provider_status') }}</span><strong>{{ __($company->stripe_subscription_id?\App\Support\UiText::status($company->subscription_status):'Not connected') }}</strong></div>@if($company->subscription_ends_at)<div><span>{{ __('dashboard.current_period_ends') }}</span><strong>{{ __('dashboard.value1_utc', ['value1' => $company->subscription_ends_at->translatedFormat('d M Y, H:i')]) }}</strong></div>@endif<div><span>{{ __('dashboard.renewal') }}</span><strong>{{ __($company->cancel_at_period_end?'Cancels at period end':($company->stripe_subscription_id?'Recurring':'Not subscribed')) }}</strong></div></div>
@if($company->stripe_customer_id && auth()->user()->can('admin.subscriptions'))<form class="admin-portal-form" method="POST" action="{{ route('admin.subscriptions.portal',$company) }}">@csrf<button class="btn btn-light btn-block">{{ __('dashboard.manage_billing_in_stripe') }} <x-icon name="arrow" size="16"/></button></form>@endif</section><div class="admin-protected-note"><x-icon name="help" size="20"/><span>{{ __('dashboard.complimentary_access_is_an_administrative_grant_it_does_not_change_charges_or_the_payment_provider_s_subscription_state_manage_payments_and_cancellation_through_the_billing_portal') }}</span></div>@can('admin.users')<a href="{{ route('admin.buyers.index',['company_id'=>$company->id]) }}" class="btn btn-light btn-block"><x-icon name="users" size="17"/> {{ __('dashboard.view_company_users') }}</a>@endcan @can('admin.orders')<a href="{{ route('admin.orders.index',['company_id'=>$company->id]) }}" class="btn btn-light btn-block"><x-icon name="box" size="17"/> {{ __('dashboard.view_company_orders') }}</a>@endcan</div></div>
@endsection
