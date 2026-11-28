@extends('layouts.public')

@php
    $locale = app()->getLocale();
    $buyUrl = auth()->check() ? route(auth()->user()->canAccessPlatform() ? 'dashboard' : 'marketplace') : route('register');
    $buyLabel = auth()->check() ? __('Your workspace') : __('Start Buying');
@endphp

@section('content')
<main id="main">
    <x-homepage-banners :banners="$sections['banners']" :buy-url="$buyUrl" :buy-label="$buyLabel"/>

    <section class="mawrid-home-entry" aria-labelledby="buying-paths-heading">
        <div class="mawrid-shell">
            <h2 id="buying-paths-heading">{{ __('Buying options for your business') }}</h2>
            <div class="mawrid-entry-paths">
                <article class="mawrid-entry-path">
                    <x-icon name="grid" size="26"/>
                    <h3>{{ __('Product categories') }}</h3>
                    <p>{{ __('Find packaging, office, cleaning, safety, and warehouse supplies.') }}</p>
                </article>
                <article class="mawrid-entry-path">
                    <x-icon name="file" size="26"/>
                    <h3>{{ __('Bulk quotes') }}</h3>
                    <p>{{ __('Send a list of items and quantities for a quote. No account needed.') }}</p>
                </article>
                <article class="mawrid-entry-path">
                    <x-icon name="users" size="26"/>
                    <h3>{{ __('Procurement demos') }}</h3>
                    <p>{{ __('See how teams manage purchase approvals and track spending.') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="mawrid-highlights" aria-labelledby="highlights-heading">
        <div class="mawrid-shell">
            <h2 id="highlights-heading">{{ __('Mawrid at a glance') }}</h2>
        <dl class="mawrid-highlights-inner">
            <div class="mawrid-stat">
                <dt>{{ __('Customers') }} <x-icon name="users" size="23"/></dt>
                <dd><bdi>{{ $settings['customers'] }}</bdi></dd>
            </div>
            <div class="mawrid-stat">
                <dt>{{ __('Products') }} <x-icon name="box" size="23"/></dt>
                <dd><bdi>{{ $settings['products'] }}</bdi></dd>
            </div>
            <div class="mawrid-stat">
                <dt>{{ __('Delivery') }} <x-icon name="clock" size="23"/></dt>
                <dd>{{ __(':hours hours', ['hours' => $settings['delivery']]) }}</dd>
            </div>
            <div class="mawrid-stat platform">
                <dt>{{ __('For all your business needs') }} <x-icon name="grid" size="23"/></dt>
                <dd>{{ __('One platform') }}</dd>
            </div>
        </dl>
        </div>
    </section>

    @include('home.sections.category-directory')
    @include('home.sections.industries', ['standalone' => false])
    @include('home.sections.workspace-preview')
    @include('home.sections.features', ['standalone' => false])
    @include('home.sections.how-it-works', ['standalone' => false])

    <section class="mawrid-pricing-band" id="pricing" aria-labelledby="pricing-heading">
        <div class="mawrid-shell mawrid-section">
            <div class="mawrid-section-heading">
                <div>
                    <h2 id="pricing-heading">{{ __('Pricing') }}</h2>
                    <p>{{ (app()->isLocale('ar') ? 'قارن باقات الاشتراك السنوية. الأسعار لا تشمل ضريبة القيمة المضافة.' : 'Compare annual subscription packages. Prices exclude VAT.') }}</p>
                </div>
                <a class="mawrid-button outline" href="{{ route('pricing') }}">{{ __('View full pricing') }}</a>
            </div>
            @include('home.pricing-plans')
        </div>
    </section>

    @include('home.sections.suppliers')
    @include('home.sections.faq', ['standalone' => false])
    @include('home.sections.contact', ['standalone' => false])
</main>
@endsection
