<span class="lp-amount">
    <x-riyal-amount :formatted="number_format($yearly ? $offer['price'] * 12 : $offer['price'])"/>
    <span>{{ $yearly ? __('/ year') : __('/ month') }}</span>
</span>
@if($yearly)
    <small class="lp-monthly-note"><x-riyal-amount :formatted="number_format($offer['price'])"/> {{ __('/ month') }}</small>
@endif
