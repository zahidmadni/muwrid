@props(['amount'])
@if($amount === 0)
    <strong>{{ app()->isLocale('ar') ? 'مجانًا' : 'Free' }}</strong>
@else
    <x-riyal-amount :amount="$amount"/> <span>{{ __('/ year') }}</span>
@endif
