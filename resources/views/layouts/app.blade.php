<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="theme-color" content="{{ $platformArea ? '#193e35' : '#166b55' }}">
    <title>@yield('title', __('dashboard.overview')) {{ __($platformArea ? 'dashboard.mawrid_admin' : 'dashboard.mawrid') }}</title>
 <link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml">
 <x-site-styles/>@stack('styles')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
 @stack('scripts')
</head>
<body @class(['dashboard-body', 'admin-body' => $platformArea, 'buyer-body' => $buyerArea || $vendorArea])>
<a class="skip-link" href="#main">{{ __('dashboard.skip_to_content') }}</a>
@include("layouts.partials.sidebar")
<div class="app-shell">
 @include("layouts.partials.topbar")
 <main class="main-content" id="main">
     <x-flash/>
     @yield('content')
     <footer class="app-footer">
         <span>{{ __($platformArea ? 'dashboard.value1_mawrid_platform_administration' : 'dashboard.value1_mawrid_made_for_better_business', ['value1' => date('Y')]) }}</span>
         <span>
             <span class="online-dot"></span> {{ __($platformArea ? 'dashboard.your_platform_in_focus' : 'dashboard.your_workspace_connected') }}</span></footer></main>
</div>
<x-whatsapp/>
</body>
</html>
