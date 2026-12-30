<header @class(['topbar', 'admin-topbar', 'workspace-topbar' => ! $platformArea])>
  <div class="admin-topbar-search-area">
   <button class="admin-sidebar-toggle" type="button" data-sidebar-toggle aria-label="{{ __('dashboard.toggle_sidebar') }}" aria-controls="sidebar" aria-expanded="true"><x-icon name="menu" size="20"/></button>
@if($platformArea && ! ($courierArea ?? false))
   <form class="admin-global-search" role="search" data-admin-global-search data-search-url="{{ route('admin.search') }}" data-searching="{{ __('dashboard.searching') }}" data-no-results="{{ __('dashboard.no_matching_records_found') }}" data-search-hint="{{ __('dashboard.type_at_least_2_characters_to_search') }}">
    <x-icon name="search" size="19"/>
    <input type="search" name="q" autocomplete="off" placeholder="{{ __('dashboard.search_orders_products_users') }}" aria-label="{{ __('dashboard.search_all_administration_records') }}" aria-controls="admin-global-search-results" aria-expanded="false">
    <kbd>Ctrl K</kbd>
    <div class="admin-search-results" id="admin-global-search-results" role="listbox" hidden></div>
   </form>
@elseif($vendorArea || $account->can('browse marketplace'))
    <form class="admin-global-search workspace-global-search" role="search" method="GET" action="{{ route($vendorArea ? 'admin.catalogue.products' : 'marketplace') }}">
        <x-icon name="search" size="19"/>
        <input type="search" name="q" maxlength="160" value="{{ ! $vendorArea || request()->routeIs('admin.catalogue.products') ? request()->string('q') : '' }}" placeholder="{{ __('dashboard.search_products_or_sku') }}" aria-label="{{ __('dashboard.search_products') }}">
    </form>
@endif
  </div>
  <div class="admin-topbar-controls">
   <a class="topbar-notifications" href="{{ route('notifications') }}" aria-label="{{ __('inbox.title') }}{{ $notificationCount ? ' ('.$notificationCount.')' : '' }}" title="{{ __('inbox.title') }}" @if(request()->routeIs('notifications')) aria-current="page" @endif>
       <x-icon name="bell" size="20"/>
       @if($notificationCount)
           <span aria-hidden="true">{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>
       @endif
   </a>
   <div class="admin-language-control"><x-language-switcher/></div>
   <span class="admin-topbar-divider" aria-hidden="true"></span>
@unless($platformArea || $vendorArea)
    @can('place orders')<a class="workspace-cart-link" href="{{ route('cart') }}" aria-label="{{ __('dashboard.shopping_cart') }}" title="{{ __('dashboard.shopping_cart') }}"><x-icon name="bag" size="19"/>@if(count(session('cart',[])))<span class="cart-count">{{ array_sum(session('cart',[])) }}</span>@endif</a>@endcan
@endunless
   @if($buyerArea)
    <x-buyer-credit-summary :limit="$account->company?->pricingPlan?->credit_limit ?? 0" :company="$account->company && $account->can('manage subscription') ? $account->company : null"/>
   @endif
   @php($userIdLabel = __('dashboard.user_id_id', ['id' => $account->id]))
   <div class="admin-account-menu" data-admin-account-menu>
    <button class="admin-account-control" type="button" aria-haspopup="true" aria-expanded="false" aria-label="{{ $account->name }} · {{ $userIdLabel }}" data-account-menu-toggle>
     <span class="admin-account-avatar"><x-user-avatar :user="$account"/><i></i></span>
     <span class="admin-account-copy"><strong>{{ $account->name }}</strong><small>{{ $roleLabel }} · {{ $userIdLabel }}</small></span>
     <x-icon class="admin-account-chevron" name="chevron" size="15"/>
    </button>
    <div class="admin-account-dropdown" role="menu">
      <div class="admin-dropdown-profile"><span class="admin-dropdown-avatar"><x-user-avatar :user="$account"/><i></i></span><span><strong>{{ $account->name }}</strong><small>{{ $roleLabel }} · {{ $userIdLabel }}</small></span></div>
      <div class="admin-dropdown-links">
       <a role="menuitem" href="{{ route('notifications') }}"><x-icon name="message" size="18"/>{{ __('inbox.title') }}</a>
       <a role="menuitem" href="{{ route($platformArea ? 'admin.account-settings' : 'settings') }}"><x-icon name="settings" size="18"/>{{ __('dashboard.settings') }}</a>
       @unless($platformArea || ! $account->company)
        <a role="menuitem" href="{{ route('subscription') }}"><x-icon name="card" size="18"/>{{ __('dashboard.subscription') }}</a>
       @endunless
      </div>
     <form method="POST" action="{{ route('logout') }}" class="admin-dropdown-logout">
      @csrf
      <button type="submit" role="menuitem">
       @if($platformArea)
        <x-icon name="logout" size="18"/>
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
