<div class="lp-terms">
    <p>{{ __('Before applicable taxes') }} · {{ __('Paid subscriptions renew monthly until canceled.') }}</p>
    @if($yearly)
        <p>{{ __('Yearly estimate based on 12 monthly payments. Subscriptions are currently billed monthly.') }}</p>
    @endif
</div>
