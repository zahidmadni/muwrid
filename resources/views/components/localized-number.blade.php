@props(['value'])
<bdi>{{ class_exists(\NumberFormatter::class)
    ? \Illuminate\Support\Number::format($value, locale: app()->getLocale() === 'ar' ? 'ar_SA' : app()->getLocale())
    : number_format($value) }}</bdi>
