<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#166b55"><title>@yield('title', __('Overview')) {{ __('· Mawrid') }}</title><link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml"><x-site-styles/>
<script src="{{ asset('js/app.js') }}" defer></script></head>
<body class="dashboard-body"><a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
<div class="sidebar-overlay" data-sidebar-close></div>
<aside class="sidebar workspace-sidebar" id="sidebar"><div class="sidebar-brand"><x-logo/><button class="icon-button mobile-only" data-sidebar-close aria-label="{{ __('Close navigation') }}"><x-icon name="close"/></button></div>
@if(auth()->user()->canAccessPlatform())
<a href="{{ route('dashboard') }}" class="admin-switch-link"><x-icon name="shield" size="17"/> {{ __('Platform administration') }} <x-icon name="arrow" size="14"/></a>
@endif
@if(auth()->user()->hasRole('Buyer'))
<div class="buyer-navigation">
<div class="nav-label">{{ __('BUYING WORKSPACE') }}</div><nav class="side-nav buyer-side-nav" aria-label="{{ __('Buyer workspace navigation') }}">
@php($buyerMenu = [
    ['dashboard','grid','Dashboard','workspace.overview'],
    ['marketplace','bag','Marketplace','marketplace'],
    ['categories','grid','Categories','categories'],
    ['cart','bag','Cart & Checkout','cart'],
    ['orders','box','Orders','orders'],
    ['rfq','file','RFQ',null],
    ['quotations','file','Quotations',null],
    ['approvals','check','Approvals',null],
    ['wallet','wallet','Invoices & Wallet','subscription'],
    ['schedule','calendar','Schedules',null],
    ['company','building','Company Management','settings'],
    ['catalogue','file','Company Pricelist & Catalogues',null],
    ['contracts','file','Contracts',null],
    ['storage','box','Storage / SmartStock',null],
    ['reports','chart','Reports & Analytics',null],
    ['support','help','Support','help'],
])
@foreach($buyerMenu as [$key,$icon,$label,$destination])
    @if($destination)
        @php($navUrl = $destination === 'help' ? route('help', ['siteLocale' => app()->getLocale()]) : route($destination))
        <a href="{{ $navUrl }}" @class(['nav-link','active'=>request()->routeIs($destination,$destination.'.*')])><x-icon :name="$icon"/><span>{{ __($label) }}</span></a>
    @else
        <span class="nav-link buyer-nav-disabled" aria-disabled="true" title="{{ __('This workspace area is not available yet.') }}"><x-icon :name="$icon"/><span>{{ __($label) }}</span><span class="buyer-nav-soon">{{ __('SOON') }}</span></span>
    @endif
@endforeach
</nav></div>
@else
<div class="nav-label">{{ __('WORKSPACE') }}</div><nav class="side-nav">
@foreach([['dashboard','grid','Overview','view dashboard'],['marketplace','bag','Marketplace','browse marketplace'],['orders','box','Orders','view dashboard'],['team','users','Team members','manage team'],['roles','shield','Roles & permissions','manage roles']] as [$route,$icon,$label,$permission])
@php($navRoute = $route === 'dashboard' && auth()->user()->canAccessPlatform() ? 'workspace.overview' : $route)
@can($permission)<a href="{{ route($navRoute) }}" @class(['nav-link','active'=>request()->routeIs($navRoute,$navRoute.'.*')])><x-icon :name="$icon"/><span>{{ __($label) }}</span>@if($route==='marketplace')<span class="nav-new">{{ __('NEW') }}</span>@endif</a>@endcan
@endforeach
</nav><div class="nav-label">{{ __('MANAGE') }}</div><nav class="side-nav"><a href="{{ route('subscription') }}" @class(['nav-link','active'=>request()->routeIs('subscription*')])><x-icon name="card"/><span>{{ __('Subscription') }}</span></a><a href="{{ route('settings') }}" @class(['nav-link','active'=>request()->routeIs('settings*')])><x-icon name="settings"/><span>{{ __('Settings') }}</span></a></nav>
@endif
<div class="sidebar-bottom">@if(auth()->user()->company->onTrial())<div class="trial-card"><span class="trial-icon"><x-icon name="spark"/></span><strong>{{ __('A smarter way to buy.') }}</strong><p>{{ __('You have :value1 days left in your free trial.', ['value1' => auth()->user()->company->trialDaysRemaining()]) }}</p><a href="{{ route('subscription') }}" class="btn btn-white btn-block">{{ __('Explore plans') }} <x-icon name="arrow" size="16"/></a></div>@endif
<div class="sidebar-profile"><span class="avatar">{{ auth()->user()->initials() }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\UiText::role(auth()->user()->getRoleNames()->first() ?? 'Member') }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" title="{{ __('Sign out') }}" aria-label="{{ __('Sign out') }}"><x-icon name="logout" size="18"/></button></form></div></div></aside>
<div class="app-shell"><header class="topbar admin-topbar workspace-topbar">
<div class="admin-topbar-search-area">
    <button class="admin-sidebar-toggle" type="button" data-sidebar-toggle aria-label="{{ __('Toggle sidebar') }}" aria-controls="sidebar" aria-expanded="true"><x-icon name="menu" size="20"/></button>
    @can('browse marketplace')<form class="admin-global-search workspace-global-search" role="search" method="GET" action="{{ route('marketplace') }}"><x-icon name="search" size="19"/><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search products or SKU…') }}" aria-label="{{ __('Search products') }}"></form>@endcan
</div>
<div class="admin-topbar-controls">
    <div class="admin-language-control"><x-language-switcher/></div>
    <span class="admin-topbar-divider" aria-hidden="true"></span>
    @can('place orders')<a class="workspace-cart-link" href="{{ route('cart') }}" aria-label="{{ __('Shopping cart') }}" title="{{ __('Shopping cart') }}"><x-icon name="bag" size="19"/>@if(count(session('cart',[])))<span class="cart-count">{{ array_sum(session('cart',[])) }}</span>@endif</a>@endcan
    <div class="admin-account-menu" data-admin-account-menu>
        <button class="admin-account-control" type="button" aria-haspopup="true" aria-expanded="false" data-account-menu-toggle>
            <span class="admin-account-avatar">{{ auth()->user()->initials() }}<i></i></span>
            <span class="admin-account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\UiText::role(auth()->user()->getRoleNames()->first() ?? 'Member') }}</small></span>
            <x-icon class="admin-account-chevron" name="chevron" size="15"/>
        </button>
        <div class="admin-account-dropdown" role="menu">
            <div class="admin-dropdown-profile"><span class="admin-dropdown-avatar">{{ auth()->user()->initials() }}<i></i></span><span><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\UiText::role(auth()->user()->getRoleNames()->first() ?? 'Member') }}</small></span></div>
            <div class="admin-dropdown-links"><a role="menuitem" href="{{ route('settings') }}"><x-icon name="settings" size="18"/>{{ __('Settings') }}</a><a role="menuitem" href="{{ route('subscription') }}"><x-icon name="card" size="18"/>{{ __('Subscription') }}</a></div>
            <form method="POST" action="{{ route('logout') }}" class="admin-dropdown-logout">@csrf<button type="submit" role="menuitem"><x-icon name="logout" size="18"/>{{ __('Sign out') }}</button></form>
        </div>
    </div>
</div>
</header>
<main class="main-content" id="main"><x-flash/>@yield('content')<footer class="app-footer"><span>{{ __('© :value1 Mawrid. Made for better business.', ['value1' => date('Y')]) }}</span><span><span class="online-dot"></span> {{ __('Your workspace, connected.') }}</span></footer></main></div><x-whatsapp/></body></html>
