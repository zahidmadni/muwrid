<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#103e2d">
    <title>@yield('title', __('Mawrid · Saudi Made with Pride'))</title>
    <x-public-seo :title="$__env->yieldContent('title', __('Mawrid · Saudi Made with Pride'))"/>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml">
    <x-site-styles/>
    <link rel="stylesheet" href="{{ asset('css/homepage.css') }}?v={{ filemtime(public_path('css/homepage.css')) }}">
    @stack('styles')
    @if(request()->routeIs('home') && count($sections['banners'] ?? []) > 1 && (Vite::isRunningHot() || is_file(public_path('build/manifest.json'))))
        @vite('resources/js/homepage-banners.js')
    @endif
    <script src="{{ asset('js/homepage.js') }}?v={{ filemtime(public_path('js/homepage.js')) }}" defer></script>
</head>
@php
    $locale = app()->getLocale();
    $address = $settings['address_'.$locale];
    $headerLinks = ['categories' => 'Category', 'industries' => 'Industries', 'pricing' => 'Pricing', 'help' => 'Help & Support', 'request-demo' => 'Request a Demo'];
    $footerLinks = ['categories' => 'Product categories', 'industries' => 'Industries', 'features' => 'Features', 'how-it-works' => 'How It Works', 'faq' => 'FAQ', 'contact' => 'Contact Us'];
    $supplierUrl = route('register-as-supplier');
    $demoUrl = route('request-demo');
    $buyUrl = auth()->check() ? route(auth()->user()->canAccessPlatform() ? 'dashboard' : 'marketplace') : route('register');
    $buyLabel = auth()->check() ? __('Your workspace') : __('Start Buying');
@endphp
<body class="mawrid-home">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
<header class="mawrid-header">
    <div class="mawrid-header-inner mawrid-shell">
        <x-logo/>
        <button class="mawrid-menu" type="button" aria-expanded="false" aria-controls="mawrid-nav" hidden>
            <x-icon name="menu"/> {{ __('Menu') }}
        </button>
        <div id="mawrid-nav" class="mawrid-nav">
            <nav aria-label="{{ __('Main navigation') }}">
                @foreach($headerLinks as $target => $label)
                    @if($target === 'industries')
                        <details class="mawrid-industry-menu">
                            <summary>{{ __($label) }}</summary>
                            <div class="mawrid-industry-panel">
                                <ul>
                                    @foreach(config('buying-guides') as $sector => $guide)
                                        @continue(!isset($guide['slug']))
                                        <li>
                                            <a href="{{ route('industries.'.$sector) }}" @if(request()->routeIs('industries.'.$sector)) aria-current="page" @endif>
                                                <span class="mawrid-industry-link-icon"><x-icon :name="$guide['icon']" size="19"/></span>
                                                <span>{{ $guide[$locale]['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                <a class="mawrid-industry-index" href="{{ route('industries') }}" @if(request()->routeIs('industries')) aria-current="page" @endif>
                                    {{ __('View buying guides') }} <x-icon name="arrow" size="17"/>
                                </a>
                            </div>
                        </details>
                    @else
                        <a href="{{ route($target) }}" @if($target === 'request-demo') class="mawrid-button compact mawrid-header-demo" @endif @if(request()->routeIs($target)) aria-current="page" @endif>
                            @if($target === 'request-demo')<span><x-icon name="calendar" size="16"/></span>@endif
                            {{ __($label) }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="mawrid-header-actions">
                <a class="mawrid-button compact mawrid-header-supplier" href="{{ $supplierUrl }}" @if(request()->routeIs('register-as-supplier')) aria-current="page" @endif>
                    <x-icon name="box" size="17"/>
                    {{ __('Register as Supplier') }}
                </a>
                @guest <a href="{{ route('login') }}">{{ __('Login') }}</a> @endguest
                <a class="mawrid-button compact" href="{{ $buyUrl }}">{{ $buyLabel }}</a>
                <x-language-switcher compact/>
            </div>
        </div>
    </div>
</header>

@yield('content')

<footer class="mawrid-footer">
    <div class="mawrid-shell">
        <div class="mawrid-footer-actions">
            <x-logo/>
            <div class="mawrid-actions">
                <a class="mawrid-button" href="{{ route('categories') }}">{{ __('Build a quote request') }}</a>
                <a class="mawrid-button outline" href="{{ $demoUrl }}">{{ __('Request a Demo') }}</a>
            </div>
        </div>
        <div class="mawrid-footer-grid">
            <div>
                <h2>{{ __('Mawrid') }}</h2>
                <p>{{ __('Mawrid is a Saudi B2B marketplace for warehouse, office, packaging, and operational supplies.') }}</p>
            </div>
            <div>
                <h2>{{ __('Quick links') }}</h2>
                @foreach($footerLinks as $target => $label)<a href="{{ route($target) }}">{{ __($label) }}</a>@endforeach
                <a href="{{ route('pricing') }}">{{ __('Pricing') }}</a>
                <a href="{{ $supplierUrl }}">{{ __('Register as Supplier') }}</a>
            </div>
            <div>
                <h2>{{ __('Product categories') }}</h2>
                @foreach(array_slice($sections['categories'], 0, 5) as $category)<a href="{{ $buyUrl }}">{{ $category['title_'.$locale] }}</a>@endforeach
                <a href="{{ route('categories') }}">{{ __('Browse categories') }}</a>
            </div>
            <div>
                <h2>{{ __('Contact Us') }}</h2>
                @include('home.contact-links')
                @if($settings['linkedin_url'])<a href="{{ $settings['linkedin_url'] }}">LinkedIn</a>@endif
                @if($settings['instagram_url'])<a href="{{ $settings['instagram_url'] }}">Instagram</a>@endif
                @if($settings['vat_number'])<span>{{ __('VAT number') }} <bdi>{{ $settings['vat_number'] }}</bdi></span>@endif
                <x-language-switcher/>
            </div>
        </div>
        <div class="mawrid-footer-legal">
            <span>{{ __('© :value1 Mawrid', ['value1' => date('Y')]) }}</span>
            <a href="{{ route('terms') }}">{{ __('Terms & Conditions') }}</a>
            @if($settings['privacy_url'])<a href="{{ $settings['privacy_url'] }}">{{ __('Privacy Policy') }}</a>@endif
            @if($settings['returns_url'])<a href="{{ $settings['returns_url'] }}">{{ __('Return & Refund Policy') }}</a>@endif
        </div>
    </div>
</footer>
<x-whatsapp :number="$settings['whatsapp'] ?? ''"/>
</body>
</html>
