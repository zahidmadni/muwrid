<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('seo.not_found') }}</title>
    <x-site-styles/>
</head>
<body class="landing-body">
    <main class="terms-content">
        <h1>{{ __('seo.not_found') }}</h1>
        <a class="btn btn-primary" href="{{ route('home') }}">{{ __('Home') }}</a>
    </main>
</body>
</html>
