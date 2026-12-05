@php
 $platformArea = ($accountArea ?? 'workspace') === 'platform';
 $vendorArea = ($accountArea ?? 'workspace') === 'vendor';
 $account = auth()->user();
 $buyerArea = ! $platformArea && ! $vendorArea && $account->hasRole('Buyer');
 $roleLabel = match (true) {
     $platformArea => $account->can('permissions.manage') ? __('dashboard.platform_admin') : ($account->getRoleNames()->implode(', ') ?: __('platform-access.staff')),
     $vendorArea => __('vendors.role_'.$vendorRole),
     default => \App\Support\UiText::role($account->getRoleNames()->first() ?? 'Member'),
 };
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="theme-color" content="{{ $platformArea ? '#193e35' : '#166b55' }}"><title>@yield('title', __('dashboard.overview')) {{ __($platformArea ? 'dashboard.mawrid_admin' : 'dashboard.mawrid') }}</title>
 <link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml">
 <x-site-styles/>@stack('styles')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
 @stack('scripts')
</head>
<body @class(['dashboard-body', 'admin-body' => $platformArea, 'buyer-body' => $buyerArea])>
<a class="skip-link" href="#main">{{ __('dashboard.skip_to_content') }}</a>
<div class="sidebar-overlay" data-sidebar-close></div>
<aside @class(['sidebar', 'workspace-sidebar' => ! $platformArea && ! $buyerArea, 'buyer-sidebar' => $buyerArea]) id="sidebar">
 <div class="sidebar-brand"><x-logo/><button class="icon-button mobile-only" data-sidebar-close aria-label="{{ __('dashboard.close_navigation') }}"><x-icon name="close"/></button></div>
@if($platformArea)
 <nav class="side-nav">
 @can('admin.view')
  <a href="{{ route('dashboard') }}" title="{{ __('dashboard.overview') }}" aria-label="{{ __('dashboard.overview') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])><x-icon name="grid"/><span>{{ __('dashboard.overview') }}</span></a>
 @endcan
 @canany(['catalog.products.view', 'catalog.categories.view', 'catalog.brands.view', 'catalog.units.view'])
  @php($catalogOpen = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.brands.*', 'admin.units.*', 'admin.barcodes.*', 'admin.promotional-offers.*', 'admin.catalogue.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $catalogOpen]) data-nav-disclosure aria-controls="catalog-subnav" aria-expanded="{{ $catalogOpen ? 'true' : 'false' }}"><x-icon name="bag"/><span>{{ __('catalog.products_and_services') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="catalog-subnav" @unless($catalogOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('catalog.products_and_services') }}">
      @foreach(['products' => 'box', 'categories' => 'grid', 'brands' => 'tag', 'units' => 'ruler'] as $section => $icon)
       @can('catalog.'.$section.'.view')
        @php($catalogItemActive = request()->routeIs('admin.'.$section.'.*') || ($section === 'products' && request()->routeIs('admin.catalogue.products', 'admin.catalogue.create', 'admin.catalogue.edit')))
        <a href="{{ route('admin.'.$section.'.index') }}" @class(['admin-subnav-link', 'active' => $catalogItemActive]) @if($catalogItemActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/> <span>{{ __('catalog.'.($section === 'products' ? 'all_products' : $section)) }}</span></a>
       @endcan
      @endforeach
      @can('catalog.products.view')
       @foreach(['barcodes' => ['print_sku_barcode', 'barcode'], 'promotional-offers' => ['promotional_offers', 'percent']] as $section => [$label, $icon])
        <a href="{{ route('admin.'.$section.'.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.'.$section.'.*')]) @if(request()->routeIs('admin.'.$section.'.*')) aria-current="page" @endif><x-icon :name="$icon" size="15"/> <span>{{ __('catalog.'.$label) }}</span></a>
       @endforeach
      @endcan
     </div>
    </div>
   </div>
  </div>
 @endcanany
 @can('admin.orders')
  @php($ordersOpen = request()->routeIs('admin.orders.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $ordersOpen]) data-nav-disclosure aria-controls="orders-subnav" aria-expanded="{{ $ordersOpen ? 'true' : 'false' }}"><x-icon name="box"/><span>{{ __('dashboard.orders') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="orders-subnav" @unless($ordersOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.orders') }}">
      @foreach(['' => ['all_orders', 'file'], 'backorder' => ['back_orders', 'clock'], 'on_hold' => ['hold_orders', 'lock']] as $status => [$label, $icon])
       @php($orderLinkActive = $ordersOpen && (in_array(request()->query('status'), ['backorder', 'on_hold'], true) ? request()->query('status') : '') === $status)
       <a href="{{ route('admin.orders.index', $status ? ['status' => $status] : []) }}" @class(['admin-subnav-link', 'active' => $orderLinkActive]) @if($orderLinkActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('dashboard.'.$label) }}</span></a>
      @endforeach
     </div>
    </div>
   </div>
  </div>
 @endcan
 @can('admin.orders')
  @php($inboundOpen = request()->routeIs('admin.inbound.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $inboundOpen]) data-nav-disclosure aria-controls="inbound-subnav" aria-expanded="{{ $inboundOpen ? 'true' : 'false' }}"><x-icon name="inbound"/><span>{{ __('dashboard.inbound') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="inbound-subnav" @unless($inboundOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.inbound') }}">
      @foreach(['receiving-notes' => ['receiving_notes', 'file'], 'put-away-batches' => ['put_away_batches', 'layers'], 'reverse-pickup' => ['reverse_pickup', 'return']] as $child => [$label, $icon])
       @php($inboundRoute = 'admin.inbound.'.$child)
       <a href="{{ route($inboundRoute) }}" @class(['admin-subnav-link', 'active' => request()->routeIs($inboundRoute)]) @if(request()->routeIs($inboundRoute)) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('dashboard.'.$label) }}</span></a>
      @endforeach
     </div>
    </div>
   </div>
  </div>
 @endcan
 @can('catalog.products.view')
  @php($inventoryOpen = request()->routeIs('admin.inventory.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $inventoryOpen]) data-nav-disclosure aria-controls="inventory-subnav" aria-expanded="{{ $inventoryOpen ? 'true' : 'false' }}"><x-icon name="layers"/><span>{{ __('dashboard.inventory') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="inventory-subnav" @unless($inventoryOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.inventory') }}">
      @foreach(['index' => ['inventory_list', 'file'], 'stock-adjustment' => ['stock_adjustment', 'adjustments'], 'stock-movement' => ['stock_movement', 'transfer'], 'expiry-date' => ['expiry_date', 'calendar']] as $child => [$label, $icon])
       @php($inventoryRoute = 'admin.inventory.'.$child)
       <a href="{{ route($inventoryRoute) }}" @class(['admin-subnav-link', 'active' => request()->routeIs($inventoryRoute)]) @if(request()->routeIs($inventoryRoute)) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('dashboard.'.$label) }}</span></a>
      @endforeach
     </div>
    </div>
   </div>
  </div>
 @endcan
 @foreach(\App\Support\AdminSidebarSections::MODULES as $section => [$sectionIcon, $pages])
  <?php
   $menuPermissions = match ($section) {
       'partners' => ['admin.users', 'inquiries.manage'],
       'employee' => ['admin.users', 'admin.view'],
       default => ['admin.view'],
   };
  ?>
  @canany($menuPermissions)
   <?php
    $sectionOpen = match ($section) {
        'partners' => request()->routeIs('admin.buyers.*', 'admin.vendors.*', 'admin.users.create', 'admin.homepage.inquiries'),
        'employee' => request()->routeIs('admin.employee.*', 'admin.users.index', 'admin.users.edit'),
        default => request()->routeIs('admin.'.$section.'.*'),
    };
   ?>
   <div>
    <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $sectionOpen]) data-nav-disclosure aria-controls="{{ $section }}-subnav" aria-expanded="{{ $sectionOpen ? 'true' : 'false' }}"><x-icon :name="$sectionIcon"/><span>{{ __('admin-modules.sections.'.$section) }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
    <div class="admin-subnav-panel" id="{{ $section }}-subnav" @unless($sectionOpen) inert @endunless>
     <div class="admin-subnav-clip">
      <div class="admin-subnav" aria-label="{{ __('admin-modules.sections.'.$section) }}">
       @foreach($pages as $page => $pageIcon)
        @can(in_array($page, ['customers', 'vendors-suppliers', 'employees'], true) ? 'admin.users' : 'admin.view')
        <?php
         [$pageRoute, $activePatterns] = match ($page) {
             'customers' => ['admin.buyers.index', ['admin.buyers.*', 'admin.users.create']],
             'vendors-suppliers' => ['admin.vendors.index', ['admin.vendors.*']],
             'employees' => ['admin.users.index', ['admin.users.index', 'admin.users.edit']],
             default => ['admin.'.$section.'.'.$page, ['admin.'.$section.'.'.$page]],
         };
         $pageActive = request()->routeIs(...$activePatterns);
        ?>
        <a href="{{ route($pageRoute) }}" @class(['admin-subnav-link', 'active' => $pageActive]) @if($pageActive) aria-current="page" @endif><x-icon :name="$pageIcon" size="15"/><span>{{ __('admin-modules.pages.'.$page) }}</span></a>
        @endcan
       @endforeach
       @if($section === 'partners')
        @can('inquiries.manage')
         <a href="{{ route('admin.homepage.inquiries', ['view' => 'supplier-requests']) }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.homepage.inquiries') && request('view') === 'supplier-requests']) @if(request()->routeIs('admin.homepage.inquiries') && request('view') === 'supplier-requests') aria-current="page" @endif><x-icon name="box" size="15"/><span>{{ __('supplier-requests.pending_requests') }}</span></a>
        @endcan
       @endif
      </div>
     </div>
    </div>
   </div>
  @endcanany
 @endforeach
 @canany(['admin.view', 'permissions.manage', 'homepage.manage', 'admin.subscriptions'])
  @php($websiteSettingsOpen = request()->routeIs('admin.homepage.index', 'admin.help.*'))
  @php($settingsOpen = $websiteSettingsOpen || request()->routeIs('admin.settings.*', 'admin.platform-roles.*', 'admin.pricing.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $settingsOpen]) data-nav-disclosure aria-controls="settings-subnav" aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}"><x-icon name="settings"/><span>{{ __('dashboard.settings') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="settings-subnav" @unless($settingsOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.settings') }}">
      @foreach(\App\Support\AdminSidebarSections::SETTINGS as $page => $icon)
       @if($page === 'tags')
        @can('permissions.manage')
         <a href="{{ route('admin.platform-roles.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.platform-roles.*')]) @if(request()->routeIs('admin.platform-roles.*')) aria-current="page" @endif><x-icon name="shield" size="15"/><span>{{ __('admin-modules.pages.user-permissions') }}</span></a>
        @endcan
       @endif
       @can('admin.view')
        @php($warehousePage = in_array($page, ['warehouse', 'locations', 'cities'], true))
        @php($settingsRoute = 'admin.settings.'.$page)
        @php($settingsPageActive = request()->routeIs($warehousePage ? $settingsRoute.'.*' : $settingsRoute))
        <a href="{{ route($warehousePage ? $settingsRoute.'.index' : $settingsRoute) }}" @class(['admin-subnav-link', 'active' => $settingsPageActive]) @if($settingsPageActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('admin-modules.pages.'.$page) }}</span></a>
       @endcan
      @endforeach
      @can('admin.subscriptions')
       <a href="{{ route('admin.pricing.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.pricing.*')]) @if(request()->routeIs('admin.pricing.*')) aria-current="page" @endif><x-icon name="wallet" size="15"/><span>{{ __('dashboard.public_pricing') }}</span></a>
      @endcan
      @can('homepage.manage')
      <div>
       <button type="button" @class(['admin-subnav-link','admin-subnav-toggle','active'=>$websiteSettingsOpen]) data-nav-disclosure aria-controls="website-settings-subnav" aria-expanded="{{ $websiteSettingsOpen ? 'true' : 'false' }}" aria-label="{{ __('dashboard.toggle_website_settings') }}"><x-icon name="globe"/><span>{{ __('dashboard.website_settings') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
       <div class="admin-subnav-panel" id="website-settings-subnav" @unless($websiteSettingsOpen) inert @endunless>
        <div class="admin-subnav-clip">
         <div class="admin-subnav" aria-label="{{ __('dashboard.website_settings') }}">
          @foreach(['business' => 'Business profile', 'banners' => 'Hero banners', 'categories' => 'Product categories', 'features' => 'Features', 'steps' => 'How it works'] as $sectionKey => $sectionLabel)
           <a href="{{ route('admin.homepage.index', ['section' => $sectionKey]) }}" @class(['admin-subnav-link','active'=>request()->routeIs('admin.homepage.index') && request()->route('section') === $sectionKey])>{{ __('dashboard.' . \Illuminate\Support\Str::slug($sectionLabel, '_')) }}</a>
          @endforeach
          <a href="{{ route('admin.help.edit') }}" @class(['admin-subnav-link','active'=>request()->routeIs('admin.help.*')])>{{ __('dashboard.help_and_faqs') }}</a>
         </div>
        </div>
       </div>
      </div>
      @endcan
     </div>
    </div>
   </div>
  </div>
 @endcanany
 </nav>
 <div class="sidebar-bottom"><x-sidebar-account :$account :$roleLabel :settings-url="route('admin.account-settings')"/></div>
@elseif($vendorArea)
 <div class="nav-label">{{ __('vendors.portal') }}</div>
 <nav class="side-nav">
  <a href="{{ route('dashboard') }}" class="nav-link active" aria-current="page"><x-icon name="grid"/><span>{{ __('dashboard.overview') }}</span></a>
  @foreach(['products' => ['my_products', 'box'], 'approvals' => ['approvals', 'check'], 'changes' => ['changes', 'transfer']] as $section => [$label, $icon])
   <a href="{{ route('vendor.catalogue.'.$section) }}" @class(['nav-link', 'active' => request()->routeIs('vendor.catalogue.'.$section)])><x-icon :name="$icon"/><span>{{ __('product-workflow.'.$label) }}</span></a>
  @endforeach
  @if($vendorRole === 'admin')
   <a href="{{ route('vendor.catalogue.create') }}" @class(['nav-link', 'active' => request()->routeIs('vendor.catalogue.create')])><x-icon name="plus"/><span>{{ __('product-workflow.create') }}</span></a>
   @foreach(['new' => 'inbound', 'bulk' => 'transfer'] as $importMode => $icon)
    @php($vendorImportRoute = 'vendor.catalogue.imports.'.$importMode)
    <a href="{{ route($vendorImportRoute) }}" @class(['nav-link', 'active' => request()->routeIs($vendorImportRoute)])><x-icon :name="$icon"/><span>{{ __('product-workflow.import_'.$importMode) }}</span></a>
   @endforeach
  @endif
  <a href="{{ route('vendor.catalogue.imports.index') }}" @class(['nav-link', 'active' => request()->routeIs('vendor.catalogue.imports.index')])><x-icon name="clock"/><span>{{ __('product-workflow.import_history') }}</span></a>
 </nav>
@else
@if(auth()->user()->canAccessPlatform())
<a href="{{ route('dashboard') }}" class="admin-switch-link"><x-icon name="shield" size="17"/> {{ __('dashboard.platform_administration') }} <x-icon name="arrow" size="14"/></a>
@endif
@if($buyerArea)
<div class="buyer-navigation">
<nav class="side-nav buyer-side-nav" aria-label="{{ __('dashboard.buyer_workspace_navigation') }}">
@php($buyerMenu = [
    ['grid','Dashboard','workspace.overview','view dashboard'],
    ['bag','Marketplace','marketplace','browse marketplace'],
    ['box','Orders','orders','view dashboard'],
    ['file','RFQ',null,null],
    ['file','Quotations',null,null],
    ['check','Approvals',null,null],
    ['wallet','Invoices & Wallet','subscription',null],
    ['calendar','Schedules',null,null],
    ['building','Company Management','settings',null],
    ['file','Company Pricelist & Catalogues',null,null],
    ['file','Contracts',null,null],
    ['box','Storage / SmartStock',null,null],
    ['chart','Reports & Analytics',null,null],
    ['help','Support','help',null],
])
@foreach($buyerMenu as [$icon, $label, $destination, $permission])
    @continue($permission && auth()->user()->cannot($permission))
    @if($destination)
        @php($navUrl = $destination === 'help' ? route('help', ['siteLocale' => app()->getLocale()]) : route($destination))
        @php($active = request()->routeIs($destination, $destination.'.*') || ($destination === 'orders' && request()->routeIs('buyer.orders.*')))
        @php($navLabel = __('dashboard.'.\Illuminate\Support\Str::slug($label, '_')))
        <a href="{{ $navUrl }}" @class(['nav-link', 'active' => $active]) title="{{ $navLabel }}" aria-label="{{ $navLabel }}" @if($active) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $navLabel }}</span></a>
    @else
        <span class="nav-link buyer-nav-disabled" aria-disabled="true" title="{{ __('dashboard.this_workspace_area_is_not_available_yet') }}"><x-icon :name="$icon"/><span>{{ __('dashboard.' . \Illuminate\Support\Str::slug($label, '_')) }}</span><span class="buyer-nav-soon">{{ __('dashboard.soon') }}</span></span>
    @endif
@endforeach
</nav></div>
@else
<div class="nav-label">{{ __('dashboard.workspace') }}</div><nav class="side-nav">
@foreach([['dashboard','grid','Overview','view dashboard'],['marketplace','bag','Marketplace','browse marketplace'],['orders','box','Orders','view dashboard'],['team','users','Team members','manage team'],['roles','shield','Roles & permissions','manage roles']] as [$route,$icon,$label,$permission])
@php($navRoute = $route === 'dashboard' && auth()->user()->canAccessPlatform() ? 'workspace.overview' : $route)
@can($permission)<a href="{{ route($navRoute) }}" @class(['nav-link','active'=>request()->routeIs($navRoute,$navRoute.'.*')])><x-icon :name="$icon"/><span>{{ __('dashboard.' . \Illuminate\Support\Str::slug($label, '_')) }}</span>@if($route==='marketplace')<span class="nav-new">{{ __('dashboard.new') }}</span>@endif</a>@endcan
@endforeach
</nav><div class="nav-label">{{ __('dashboard.manage') }}</div><nav class="side-nav"><a href="{{ route('subscription') }}" @class(['nav-link','active'=>request()->routeIs('subscription*')])><x-icon name="card"/><span>{{ __('dashboard.subscription') }}</span></a><a href="{{ route('settings') }}" @class(['nav-link','active'=>request()->routeIs('settings*')])><x-icon name="settings"/><span>{{ __('dashboard.settings') }}</span></a></nav>
@endif
<div class="sidebar-bottom">@if(auth()->user()->company->onTrial())<div class="trial-card"><span class="trial-icon"><x-icon name="spark"/></span><strong>{{ __('dashboard.a_smarter_way_to_buy') }}</strong><p>{{ __('dashboard.you_have_value1_days_left_in_your_free_trial', ['value1' => auth()->user()->company->trialDaysRemaining()]) }}</p><a href="{{ route('subscription') }}" class="btn btn-white btn-block">{{ __('dashboard.explore_plans') }} <x-icon name="arrow" size="16"/></a></div>@endif
@if($buyerArea)
    <x-sidebar-account :$account :$roleLabel :settings-url="route('settings')"/>
@else
<div class="sidebar-profile"><span class="avatar">{{ auth()->user()->initials() }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ $roleLabel }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" title="{{ __('dashboard.sign_out') }}" aria-label="{{ __('dashboard.sign_out') }}"><x-icon name="logout" size="18"/></button></form></div>
@endif
</div>
@endif
</aside>
<div class="app-shell">
 <header @class(['topbar', 'admin-topbar', 'workspace-topbar' => ! $platformArea])>
  <div class="admin-topbar-search-area">
   <button class="admin-sidebar-toggle" type="button" data-sidebar-toggle aria-label="{{ __('dashboard.toggle_sidebar') }}" aria-controls="sidebar" aria-expanded="true"><x-icon name="menu" size="20"/></button>
@if($platformArea)
   <form class="admin-global-search" role="search" data-admin-global-search data-search-url="{{ route('admin.search') }}" data-searching="{{ __('dashboard.searching') }}" data-no-results="{{ __('dashboard.no_matching_records_found') }}" data-search-hint="{{ __('dashboard.type_at_least_2_characters_to_search') }}">
    <x-icon name="search" size="19"/>
    <input type="search" name="q" autocomplete="off" placeholder="{{ __('dashboard.search_orders_products_users') }}" aria-label="{{ __('dashboard.search_all_administration_records') }}" aria-controls="admin-global-search-results" aria-expanded="false">
    <kbd>Ctrl K</kbd>
    <div class="admin-search-results" id="admin-global-search-results" role="listbox" hidden></div>
   </form>
@elseif(! $vendorArea)
    @can('browse marketplace')<form class="admin-global-search workspace-global-search" role="search" method="GET" action="{{ route('marketplace') }}"><x-icon name="search" size="19"/><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('dashboard.search_products_or_sku') }}" aria-label="{{ __('dashboard.search_products') }}"></form>@endcan
@endif
  </div>
  <div class="admin-topbar-controls">
   <div class="admin-language-control"><x-language-switcher/></div>
   <span class="admin-topbar-divider" aria-hidden="true"></span>
@unless($platformArea || $vendorArea)
    @can('place orders')<a class="workspace-cart-link" href="{{ route('cart') }}" aria-label="{{ __('dashboard.shopping_cart') }}" title="{{ __('dashboard.shopping_cart') }}"><x-icon name="bag" size="19"/>@if(count(session('cart',[])))<span class="cart-count">{{ array_sum(session('cart',[])) }}</span>@endif</a>@endcan
@endunless
   @if($buyerArea)
    <x-buyer-credit-summary :limit="$account->company?->pricingPlan?->credit_limit ?? 0"/>
   @endif
   <div class="admin-account-menu" data-admin-account-menu>
    <button class="admin-account-control" type="button" aria-haspopup="true" aria-expanded="false" aria-label="{{ $account->name }}" data-account-menu-toggle>
     <span class="admin-account-avatar">{{ $account->initials() }}<i></i></span>
     @if($platformArea)
      <span class="admin-account-copy"><strong>{{ $roleLabel }}</strong><small>{{ $account->name }} · {{ __('dashboard.user_id_id', ['id' => $account->id]) }}</small></span>
     @else
      <span class="admin-account-copy"><strong>{{ $account->name }}</strong><small>{{ $roleLabel }}</small></span>
     @endif
     <x-icon class="admin-account-chevron" name="chevron" size="15"/>
    </button>
    <div @class(['admin-account-dropdown', 'platform-account-dropdown' => $platformArea]) role="menu">
     @if($platformArea)
      <div class="platform-account-mobile-identity">
       <strong>{{ $roleLabel }}</strong>
       <small>{{ $account->name }}</small>
      </div>
     @else
      <div class="admin-dropdown-profile"><span class="admin-dropdown-avatar">{{ $account->initials() }}<i></i></span><span><strong>{{ $account->name }}</strong><small>{{ $roleLabel }}</small></span></div>
     @endif
     @unless($vendorArea)
      <div class="admin-dropdown-links">
       <a role="menuitem" href="{{ route($platformArea ? 'admin.account-settings' : 'settings') }}"><x-icon name="settings" size="18"/>{{ __('dashboard.settings') }}</a>
       @unless($platformArea)
        <a role="menuitem" href="{{ route('subscription') }}"><x-icon name="card" size="18"/>{{ __('dashboard.subscription') }}</a>
       @endunless
      </div>
     @endunless
     <form method="POST" action="{{ route('logout') }}" class="admin-dropdown-logout">
      @csrf
      <button type="submit" role="menuitem">
       @if($platformArea)
        <span class="platform-account-action-icon"><x-icon name="logout" size="17"/></span>
       @else
        <x-icon name="logout" size="18"/>
       @endif
       {{ __('dashboard.sign_out') }}
      </button>
     </form>
    </div>
   </div>
  </div>
 </header>
 <main class="main-content" id="main"><x-flash/>@yield('content')<footer class="app-footer"><span>{{ __($platformArea ? 'dashboard.value1_mawrid_platform_administration' : 'dashboard.value1_mawrid_made_for_better_business', ['value1' => date('Y')]) }}</span><span><span class="online-dot"></span> {{ __($platformArea ? 'dashboard.your_platform_in_focus' : 'dashboard.your_workspace_connected') }}</span></footer></main>
</div>
<x-whatsapp/>
</body>
</html>
