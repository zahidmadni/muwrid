@php
    $sar = fn (int $price) => __('buyer-prices.sar', ['price' => number_format($price / 100, 2)]);
    $priceText = fn (?int $price) => $price === null ? __('buyer-activity.normal_price', ['price' => $sar($changes['regular'])]) : $sar($price);
@endphp
<small><bdi>{{ $changes['product'][app()->getLocale()] ?? $changes['product']['sku'] }}</bdi> · <bdi>{{ $changes['product']['sku'] }}</bdi></small>
<small>{{ __('buyer-activity.change', ['from' => $priceText($changes['before']['price']), 'to' => $priceText($changes['after']['price'])]) }}</small>
