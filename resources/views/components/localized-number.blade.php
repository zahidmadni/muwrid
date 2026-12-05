@props(['value', 'decimals' => null])
<bdi>{{ class_exists(\NumberFormatter::class)
    ? \Illuminate\Support\Number::format($value, precision: $decimals, locale: app()->getLocale() === 'ar' ? 'ar_SA' : app()->getLocale())
    : number_format($value, $decimals ?? 0) }}</bdi>
