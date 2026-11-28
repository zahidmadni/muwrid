@props(['title'])
@php
    $page = request()->route()?->getName();
    $defaultLocale = config('localization.default');
    $description = __('seo.descriptions.'.$page);
    if (! is_string($description) || $description === 'seo.descriptions.'.$page) {
        $description = __('seo.descriptions.default');
    }
@endphp
<meta name="description" content="{{ $description }}">
@if(in_array($page, \App\Support\PublicPages::indexable(), true))
    @php($canonical = route($page, ['siteLocale' => app()->getLocale()]))
    <link rel="canonical" href="{{ $canonical }}">
    @foreach(\App\Support\PublicPages::alternateLocales() as $language => $target)
        <link rel="alternate" hreflang="{{ $language }}" href="{{ route($page, ['siteLocale' => $target]) }}">
    @endforeach
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ trim(strip_tags($title)) }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_SA' : 'en_SA' }}">
    @if($page === 'home')
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Mawrid',
            'url' => route('home', ['siteLocale' => $defaultLocale]),
            'inLanguage' => config('localization.supported'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
    @endif
@else
    <meta name="robots" content="noindex, follow">
@endif
