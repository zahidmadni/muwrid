<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#103e2d">
    <title>@yield('title', __('site.mawrid_saudi_made_with_pride'))</title>
    <x-public-seo :title="$__env->yieldContent('title', __('site.mawrid_saudi_made_with_pride'))"/>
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
    $buyLabel = auth()->check() ? __('site.your_workspace') : __('site.start_buying');
@endphp
<body class="mawrid-home">
<a class="skip-link" href="#main">{{ __('site.skip_to_content') }}</a>
<header class="mawrid-header">
    <div class="mawrid-header-inner mawrid-shell">
        <x-logo/>
        <button class="mawrid-menu" type="button" aria-expanded="false" aria-controls="mawrid-nav" hidden>
            <x-icon name="menu"/> {{ __('site.menu') }}
        </button>
        <div id="mawrid-nav" class="mawrid-nav">
            <nav aria-label="{{ __('site.main_navigation') }}">
                @foreach($headerLinks as $target => $label)
                    @if($target === 'industries')
                        <details class="mawrid-industry-menu">
                            <summary>{{ __('site.' . \Illuminate\Support\Str::slug($label, '_')) }}</summary>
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
                                    {{ __('site.view_buying_guides') }} <x-icon name="arrow" size="17"/>
                                </a>
                            </div>
                        </details>
                    @else
                        <a href="{{ route($target) }}" @if($target === 'request-demo') class="mawrid-button compact mawrid-header-demo" @endif @if(request()->routeIs($target)) aria-current="page" @endif>
                            @if($target === 'request-demo')<span><x-icon name="calendar" size="16"/></span>@endif
                            {{ __('site.' . \Illuminate\Support\Str::slug($label, '_')) }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="mawrid-header-actions">
                <a class="mawrid-button compact mawrid-header-supplier" href="{{ $supplierUrl }}" @if(request()->routeIs('register-as-supplier')) aria-current="page" @endif>
                    <x-icon name="box" size="17"/>
                    {{ __('site.register_as_supplier') }}
                </a>
                @guest <a href="{{ route('login') }}">{{ __('site.login') }}</a> @endguest
                <a class="mawrid-button compact" href="{{ $buyUrl }}">{{ $buyLabel }}</a>
                <x-language-switcher compact/>
            </div>
        </div>
    </div>
</header>

@yield('content')

<footer class="mawrid-footer">
    <div class="mawrid-shell">
        <section class="mawrid-footer-lead" aria-labelledby="footer-lead-heading">
            <div class="mawrid-footer-lead-copy">
                <span class="mawrid-footer-kicker"><i></i>{{ __('site.ui_footer_kicker') }}</span>
                <h2 id="footer-lead-heading">{{ __('site.ui_footer_headline') }}</h2>
                <p>{{ __('site.ui_footer_description') }}</p>
            </div>
            <div class="mawrid-footer-lead-actions">
                <a class="mawrid-button" href="{{ route('categories') }}">{{ __('site.build_a_quote_request') }} <x-icon name="arrow" size="17"/></a>
                <a class="mawrid-button outline" href="{{ $demoUrl }}">{{ __('site.request_a_demo') }}</a>
            </div>
        </section>
        <div class="mawrid-footer-grid">
            <div class="mawrid-footer-brand">
                <x-logo/>
                <p>{{ __('site.mawrid_is_a_saudi_b2b_marketplace_for_warehouse_office_packaging_and_operational_supplies') }}</p>
                <span class="mawrid-footer-origin"><i></i>{{ __('site.a_smarter_way_to_buy') }}</span>
            </div>
            <nav aria-label="{{ __('site.quick_links') }}">
                <h2>{{ __('site.quick_links') }}</h2>
                @foreach($footerLinks as $target => $label)<a href="{{ route($target) }}">{{ __('site.' . \Illuminate\Support\Str::slug($label, '_')) }}</a>@endforeach
                <a href="{{ route('pricing') }}">{{ __('site.pricing') }}</a>
                <a href="{{ $supplierUrl }}">{{ __('site.register_as_supplier') }}</a>
            </nav>
            <nav aria-label="{{ __('site.product_categories') }}">
                <h2>{{ __('site.product_categories') }}</h2>
                @foreach(array_slice($sections['categories'], 0, 5) as $category)<a href="{{ $buyUrl }}">{{ $category['title_'.$locale] }}</a>@endforeach
                <a href="{{ route('categories') }}">{{ __('site.browse_categories') }}</a>
            </nav>
            <div class="mawrid-footer-contact">
                <h2>{{ __('site.contact_us') }}</h2>
                @include('home.contact-links')
                @if($settings['linkedin_url'])<a href="{{ $settings['linkedin_url'] }}">LinkedIn</a>@endif
                @if($settings['instagram_url'])<a href="{{ $settings['instagram_url'] }}">Instagram</a>@endif
                @if($settings['vat_number'])<span>{{ __('site.vat_number') }} <bdi>{{ $settings['vat_number'] }}</bdi></span>@endif
                <x-language-switcher/>
            </div>
        </div>
        <div class="mawrid-footer-legal">
            <span>{{ __('site.value1_mawrid', ['value1' => date('Y')]) }}</span>
            <nav aria-label="{{ __('site.ui_footer_legal_information') }}">
                <a href="{{ route('terms') }}">{{ __('site.terms_conditions') }}</a>
                @if($settings['privacy_url'])<a href="{{ $settings['privacy_url'] }}">{{ __('site.privacy_policy') }}</a>@endif
                @if($settings['returns_url'])<a href="{{ $settings['returns_url'] }}">{{ __('site.return_refund_policy') }}</a>@endif
            </nav>
        </div>
    </div>
</footer>
<x-whatsapp :number="$settings['whatsapp'] ?? ''"/>
</body>
</html>
