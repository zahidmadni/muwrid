@props(['amount'])
<strong class="mawrid-riyal-amount" dir="ltr">
    <img src="{{ asset('images/saudi-riyal.svg') }}" width="18" height="20" alt="{{ app()->isLocale('ar') ? 'ريال سعودي' : 'Saudi riyals' }}">
    <x-localized-number :value="$amount"/>
</strong>
