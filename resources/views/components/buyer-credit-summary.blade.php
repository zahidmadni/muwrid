@props(['limit', 'company' => null])
{{-- $company: only for people who may see the wallet. --}}
@php
    $limitAmount = (float) $limit;
    $limitDecimals = $limitAmount === floor($limitAmount) ? 0 : 2;
    $numberLocale = app()->isLocale('ar') ? 'ar_SA' : app()->getLocale();
    $formattedLimit = class_exists(\NumberFormatter::class)
        ? \Illuminate\Support\Number::format($limitAmount, precision: $limitDecimals, locale: $numberLocale)
        : number_format($limitAmount, $limitDecimals);
    $formattedZero = class_exists(\NumberFormatter::class)
        ? \Illuminate\Support\Number::format(0, locale: $numberLocale)
        : '0';
    $recent = $company?->walletEntries()->with('payment:id,plan')->latest('id')->limit(3)->get();
@endphp

<div class="buyer-credit-summary" data-topbar-disclosure>
    <button type="button" class="buyer-credit-toggle" data-account-menu-toggle
        aria-label="{{ __($company === null ? 'dashboard.company_credit_limit' : 'payments.wallet_and_credit') }}"
        aria-controls="buyer-credit-panel" aria-expanded="false">
        <x-icon name="wallet" size="19"/>
    </button>
    <section class="buyer-credit-popover" id="buyer-credit-panel" aria-label="{{ __($company === null ? 'dashboard.company_credit_limit' : 'payments.wallet_and_credit') }}">
        @if($company)
            <div class="wallet-card">
                <div class="wallet-card-top"><span>{{ __('payments.wallet_balance') }}</span><x-icon name="wallet" size="20"/></div>
                <div class="wallet-card-amount"><x-riyal-amount :amount="$company->wallet_balance / 100" :decimals="2"/></div>
                <small>{{ $company->name }}</small>
                <div class="wallet-card-actions">
                    <a href="{{ route('wallet', ['recharge' => 1]) }}"><x-icon name="plus" size="16"/>{{ __('payments.recharge_short') }}</a>
                    <a href="{{ route('wallet') }}"><x-icon name="clock" size="16"/>{{ __('payments.transactions_short') }}</a>
                    <a href="{{ route('invoices') }}"><x-icon name="file" size="16"/>{{ __('payments.invoices') }}</a>
                </div>
            </div>
            @if($recent->isNotEmpty())
                <div class="wallet-recent">
                    <h3>{{ __('payments.recent') }}</h3>
                    @foreach($recent as $entry)
                        <div>
                            <span @class(['wallet-recent-icon', 'in' => $entry->amount > 0])><x-icon :name="$entry->amount > 0 ? 'plus' : 'arrow'" size="15"/></span>
                            <span class="wallet-recent-text">{{ $entry->title() }}<small>{{ $entry->created_at->translatedFormat('d M Y') }}</small></span>
                            <span @class(['wallet-recent-amount', 'in' => $entry->amount > 0]) dir="ltr">{{ $entry->amount > 0 ? '+' : '−' }} <x-riyal-amount :amount="abs($entry->amount) / 100" :decimals="2"/></span>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        <div class="credit-block">
            <div class="credit-row"><span>{{ __('dashboard.remaining_credit_limit') }}</span><x-riyal-amount :amount="$limitAmount" :decimals="$limitDecimals"/></div>
            <progress value="0" max="100" aria-label="{{ __('dashboard.credit_consumed') }}"></progress>
            <div class="credit-row credit-used"><span>{{ __('dashboard.credit_consumed') }}</span><span>{{ __('dashboard.credit_used_of_limit', ['used' => $formattedZero, 'limit' => $formattedLimit]) }}</span></div>
            <dl class="credit-tiles">
                <div><dt>{{ __('dashboard.total_unpaid_invoices') }}</dt><dd><x-riyal-amount :amount="0"/></dd></div>
                <div><dt>{{ __('dashboard.oldest_unpaid_invoice_age') }}</dt><dd>{{ trans_choice('dashboard.unpaid_invoice_days', 0) }}</dd></div>
            </dl>
        </div>
    </section>
</div>
