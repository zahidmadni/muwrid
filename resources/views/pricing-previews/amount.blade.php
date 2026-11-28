<span class="lp-amount">
    <span>{{ __('SAR') }}</span>
    <strong><bdi>{{ number_format($yearly ? $offer['price'] * 12 : $offer['price']) }}</bdi></strong>
    <span>{{ $yearly ? __('/ year') : __('/ month') }}</span>
</span>
@if($yearly)
    <small class="lp-monthly-note">{{ __('SAR') }} <bdi>{{ number_format($offer['price']) }}</bdi> {{ __('/ month') }}</small>
@endif
