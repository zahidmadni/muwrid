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
@else
    @can('browse marketplace')<form class="admin-global-search workspace-global-search" role="search" method="GET" action="{{ route('marketplace') }}"><x-icon name="search" size="19"/><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('dashboard.search_products_or_sku') }}" aria-label="{{ __('dashboard.search_products') }}"></form>@endcan
@endif
  </div>
  <div class="admin-topbar-controls">
   <div class="admin-language-control"><x-language-switcher/></div>
   <span class="admin-topbar-divider" aria-hidden="true"></span>
@unless($platformArea)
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
      <div class="admin-dropdown-links">
       <a role="menuitem" href="{{ route($platformArea ? 'admin.account-settings' : 'settings') }}"><x-icon name="settings" size="18"/>{{ __('dashboard.settings') }}</a>
       @unless($platformArea)
        <a role="menuitem" href="{{ route('subscription') }}"><x-icon name="card" size="18"/>{{ __('dashboard.subscription') }}</a>
       @endunless
      </div>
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
