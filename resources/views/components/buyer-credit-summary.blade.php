@props(['limit'])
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
@endphp

<div class="buyer-credit-summary" data-topbar-disclosure>
    <button type="button" class="buyer-credit-toggle" data-account-menu-toggle
        aria-label="{{ __('dashboard.company_credit_limit') }}"
        aria-controls="buyer-credit-panel" aria-expanded="false">
        <x-icon name="wallet" size="19"/>
    </button>
    <section class="buyer-credit-popover" id="buyer-credit-panel" aria-label="{{ __('dashboard.company_credit_limit') }}">
        <div class="buyer-credit-overview">
            <div>
                <span>{{ __('dashboard.remaining_credit_limit') }}</span>
                <x-riyal-amount :amount="$limitAmount" :decimals="$limitDecimals"/>
            </div>
            <progress value="0" max="100" aria-label="{{ __('dashboard.credit_consumed') }}"></progress>
            <div>
                <span>{{ __('dashboard.credit_consumed') }}</span>
                <strong>{{ __('dashboard.credit_used_of_limit', [
                    'used' => $formattedZero,
                    'limit' => $formattedLimit,
                ]) }}</strong>
            </div>
        </div>
        <dl class="buyer-credit-balances">
            <div><dt>{{ __('dashboard.company_credit_limit') }}</dt><dd><x-riyal-amount :amount="$limitAmount" :decimals="$limitDecimals"/></dd></div>
            <div><dt>{{ __('dashboard.total_unpaid_invoices') }}</dt><dd><x-riyal-amount :amount="0"/></dd></div>
            <div><dt>{{ __('dashboard.oldest_unpaid_invoice_age') }}</dt><dd><strong>{{ trans_choice('dashboard.unpaid_invoice_days', 0) }}</strong></dd></div>
        </dl>
    </section>
</div>
