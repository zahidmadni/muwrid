<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="theme-color" content="#193e35"><title>@yield('title', __('Overview')) {{ __('· Mawrid Admin') }}</title>
 <link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml">
 <x-site-styles/>@stack('styles')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
 @stack('scripts')
</head>
<body class="dashboard-body admin-body">
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
@php($platformLabel = auth()->user()->can('permissions.manage') ? __('Platform Admin') : __('Platform access'))
<div class="sidebar-overlay" data-sidebar-close></div>
<aside class="sidebar" id="sidebar">
 <div class="sidebar-brand"><x-logo/><button class="icon-button mobile-only" data-sidebar-close aria-label="{{ __('Close navigation') }}"><x-icon name="close"/></button></div>
 <div class="nav-label">{{ __('ADMINISTRATION') }}</div>
 <nav class="side-nav">
 @foreach([['dashboard','grid','Overview'],['subscriptions','card','Subscriptions'],['users','users','Users'],['products','bag','Products'],['roles','shield','Roles & permissions'],['orders','box','Orders']] as [$section,$icon,$label])
 @can($section === 'dashboard' ? 'admin.view' : 'admin.'.$section)
  <a href="{{ route($section === 'dashboard' ? 'dashboard' : 'admin.'.$section.'.index') }}" title="{{ __($label) }}" aria-label="{{ __($label) }}" @class(['nav-link','active'=>request()->routeIs($section === 'dashboard' ? 'dashboard' : 'admin.'.$section.'.*')])><x-icon :name="$icon"/><span>{{ __($label) }}</span></a>
 @endcan
 @endforeach
 @can('admin.subscriptions')
  <a href="{{ route('admin.pricing.index') }}" title="{{ __('Public pricing') }}" aria-label="{{ __('Public pricing') }}" @class(['nav-link', 'active' => request()->routeIs('admin.pricing.*')])><x-icon name="wallet"/><span>{{ __('Public pricing') }}</span></a>
 @endcan
 @can('permissions.manage')
  <a href="{{ route('admin.platform-roles.index') }}" title="{{ __('Platform roles') }}" aria-label="{{ __('Platform roles') }}" @class(['nav-link', 'active' => request()->routeIs('admin.platform-roles.*')])><x-icon name="shield"/><span>{{ __('Platform roles') }}</span></a>
 @endcan
 @can('homepage.manage')
  <a href="{{ route('admin.homepage.index') }}" title="{{ __('Homepage') }}" aria-label="{{ __('Homepage') }}" @class(['nav-link', 'active' => request()->routeIs('admin.homepage.index')])><x-icon name="settings"/><span>{{ __('Homepage') }}</span></a>
  <a href="{{ route('admin.help.edit') }}" title="{{ __('Help & Support') }}" aria-label="{{ __('Help & Support') }}" @class(['nav-link', 'active' => request()->routeIs('admin.help.*')])><x-icon name="help"/><span>{{ __('Help & Support') }}</span></a>
 @endcan
 @can('inquiries.manage')
  <a href="{{ route('admin.homepage.inquiries') }}" title="{{ __('Website inquiries') }}" aria-label="{{ __('Website inquiries') }}" @class(['nav-link', 'active' => request()->routeIs('admin.homepage.inquiries')])><x-icon name="users"/><span>{{ __('Website inquiries') }}</span></a>
 @endcan
 </nav>
 <div class="sidebar-bottom">
  <div class="sidebar-profile"><span class="avatar">{{ auth()->user()->initials() }}</span><div>@can('admin.users')<a href="{{ route('admin.users.edit', auth()->user()) }}"><strong>{{ auth()->user()->name }}</strong></a>@else<strong>{{ auth()->user()->name }}</strong>@endcan<small>{{ $platformLabel }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" aria-label="{{ __('Sign out') }}" title="{{ __('Sign out') }}"><x-icon name="logout" size="18"/></button></form></div>
 </div>
</aside>
<div class="app-shell">
 <header class="topbar admin-topbar">
  <div class="admin-topbar-search-area">
   <button class="admin-sidebar-toggle" type="button" data-sidebar-toggle aria-label="{{ __('Toggle sidebar') }}" aria-controls="sidebar" aria-expanded="true"><x-icon name="menu" size="20"/></button>
   <form class="admin-global-search" role="search" data-admin-global-search data-search-url="{{ route('admin.search') }}" data-searching="{{ __('Searching…') }}" data-no-results="{{ __('No matching records found.') }}" data-search-hint="{{ __('Type at least 2 characters to search.') }}">
    <x-icon name="search" size="19"/>
    <input type="search" name="q" autocomplete="off" placeholder="{{ __('Search orders, products, users…') }}" aria-label="{{ __('Search all administration records') }}" aria-controls="admin-global-search-results" aria-expanded="false">
    <kbd>Ctrl K</kbd>
    <div class="admin-search-results" id="admin-global-search-results" role="listbox" hidden></div>
   </form>
  </div>
  <div class="admin-topbar-controls">
   <div class="admin-language-control"><x-language-switcher/></div>
   <span class="admin-topbar-divider" aria-hidden="true"></span>
   <div class="admin-account-menu" data-admin-account-menu>
    <button class="admin-account-control" type="button" aria-haspopup="true" aria-expanded="false" data-account-menu-toggle>
     <span class="admin-account-avatar">{{ auth()->user()->initials() }}<i></i></span>
     <span class="admin-account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ $platformLabel }} · {{ __('User ID: :id', ['id' => auth()->id()]) }}</small></span>
     <x-icon class="admin-account-chevron" name="chevron" size="15"/>
    </button>
    <div class="admin-account-dropdown" role="menu">
     <div class="admin-dropdown-profile">
      <span class="admin-dropdown-avatar">{{ auth()->user()->initials() }}<i></i></span>
      <span><strong>{{ auth()->user()->name }}</strong><small>{{ $platformLabel }}</small></span>
     </div>
     <div class="admin-dropdown-links">
      @can('admin.users')<a role="menuitem" href="{{ route('admin.users.edit', auth()->user()) }}"><x-icon name="users" size="18"/>{{ __('Profile') }}</a>@endcan
      @can('homepage.manage')<a role="menuitem" href="{{ route('admin.homepage.index') }}"><x-icon name="settings" size="18"/>{{ __('Settings') }}</a>@endcan
     </div>
     <form method="POST" action="{{ route('logout') }}" class="admin-dropdown-logout">@csrf<button type="submit" role="menuitem"><x-icon name="logout" size="18"/>{{ __('Sign out') }}</button></form>
    </div>
   </div>
  </div>
 </header>
 <main class="main-content" id="main"><x-flash/>@yield('content')<footer class="app-footer"><span>{{ __('© :value1 Mawrid · Platform administration', ['value1' => date('Y')]) }}</span><span><span class="online-dot"></span> {{ __('Your platform, in focus.') }}</span></footer></main>
</div>
<x-whatsapp/></body></html>
