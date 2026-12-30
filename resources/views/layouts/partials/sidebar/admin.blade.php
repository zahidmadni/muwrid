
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
 @if(! auth()->user()?->can('view-orders') && (auth()->user()?->can('manage-pickups') || auth()->user()?->can('pickups.collect')))
  <a href="{{ route('pickups.index') }}" @class(['nav-link','active'=>request()->routeIs('pickups.*')])><x-icon name="truck"/><span>{{ __('pickups.title') }}</span></a>
 @endif
 @can('view-orders')
  @php($ordersOpen = request()->routeIs('admin.orders.*', 'orders', 'orders.show', 'pickups.*') && !request()->routeIs('admin.orders.reminders', 'admin.orders.reminders.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $ordersOpen]) data-nav-disclosure aria-controls="orders-subnav" aria-expanded="{{ $ordersOpen ? 'true' : 'false' }}"><x-icon name="box"/><span>{{ __('dashboard.orders') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="orders-subnav" @unless($ordersOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.orders') }}">
      @foreach(['' => ['all_orders', 'file'], 'backorder' => ['back_orders', 'clock'], 'on_hold' => ['hold_orders', 'lock']] as $status => [$label, $icon])
       @php($orderLinkActive = $ordersOpen && !request()->routeIs('pickups.*') && (in_array(request()->query('status'), ['backorder', 'on_hold'], true) ? request()->query('status') : '') === $status)
       <a href="{{ route('admin.orders.index', $status ? ['status' => $status] : []) }}" @class(['admin-subnav-link', 'active' => $orderLinkActive]) @if($orderLinkActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('dashboard.'.$label) }}</span></a>
      @endforeach
      @can('manage-pickups')
      <a href="{{ route('pickups.index') }}" @class(['admin-subnav-link','active'=>request()->routeIs('pickups.*')]) @if(request()->routeIs('pickups.*')) aria-current="page" @endif><x-icon name="truck" size="15"/><span>{{ __('pickups.title') }}</span></a>
      @endcan
     </div>
    </div>
   </div>
  </div>
 @endcan
 @can('receive-goods')
  @php($inboundOpen = request()->routeIs('admin.inbound.*', 'admin.returns.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $inboundOpen]) data-nav-disclosure aria-controls="inbound-subnav" aria-expanded="{{ $inboundOpen ? 'true' : 'false' }}"><x-icon name="inbound"/><span>{{ __('dashboard.inbound') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="inbound-subnav" @unless($inboundOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('dashboard.inbound') }}">
      @foreach(['receiving-notes' => ['receiving_notes', 'file'], 'put-away-batches' => ['put_away_batches', 'layers'], 'reverse-pickup' => ['reverse_pickup', 'return']] as $child => [$label, $icon])
       @continue($child === 'put-away-batches' && auth()->user()->cannot('admin.orders'))
       @php($inboundRoute = $child === 'reverse-pickup' ? 'admin.returns.index' : 'admin.inbound.'.$child)
       @php($inboundActive = $child === 'reverse-pickup' ? request()->routeIs('admin.returns.*') : request()->routeIs($inboundRoute, $inboundRoute.'.*'))
       <a href="{{ route($inboundRoute) }}" @class(['admin-subnav-link', 'active' => $inboundActive]) @if($inboundActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ $child === 'reverse-pickup' ? __('returns.title') : __('dashboard.'.$label) }}</span></a>
      @endforeach
     </div>
    </div>
   </div>
  </div>
 @endcan
 @if(auth()->user()->can('pick-orders') || auth()->user()->can('manage-deliveries'))
  @php($outboundOpen = request()->routeIs('admin.outbound.*'))
  <div>
   <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $outboundOpen]) data-nav-disclosure aria-controls="outbound-subnav" aria-expanded="{{ $outboundOpen ? 'true' : 'false' }}"><x-icon name="truck"/><span>{{ __('fulfilment.outbound') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
   <div class="admin-subnav-panel" id="outbound-subnav" @unless($outboundOpen) inert @endunless>
    <div class="admin-subnav-clip">
     <div class="admin-subnav" aria-label="{{ __('fulfilment.outbound') }}">
      @foreach(['picking' => ['barcode', 'pick-orders'], 'packing' => ['box', 'pick-orders'], 'deliveries' => ['truck', 'manage-deliveries']] as $child => [$icon, $ability])
       @continue(auth()->user()->cannot($ability))
       @php($outboundActive = request()->routeIs('admin.outbound.'.$child, 'admin.outbound.'.$child.'.*'))
       <a href="{{ route('admin.outbound.'.$child) }}" @class(['admin-subnav-link', 'active' => $outboundActive]) @if($outboundActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('fulfilment.'.$child) }}</span></a>
      @endforeach
     </div>
    </div>
   </div>
  </div>
 @endif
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
        'partners' => request()->routeIs('admin.buyers.*', 'admin.vendors.*', 'admin.vendor-rankings.*', 'admin.users.create', 'admin.homepage.inquiries'),
        'employee' => request()->routeIs('admin.employee.*', 'admin.users.index', 'admin.users.edit', 'admin.users.create-staff'),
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
             'employees' => ['admin.users.index', ['admin.users.index', 'admin.users.edit', 'admin.users.create-staff']],
             default => ['admin.'.$section.'.'.$page, ['admin.'.$section.'.'.$page]],
         };
         $pageActive = request()->routeIs(...$activePatterns);
        ?>
        <a href="{{ route($pageRoute) }}" @class(['admin-subnav-link', 'active' => $pageActive]) @if($pageActive) aria-current="page" @endif><x-icon :name="$pageIcon" size="15"/><span>{{ __('admin-modules.pages.'.$page) }}</span></a>
        @endcan
       @endforeach
       @if($section === 'partners')
        @can('admin.users')
         <a href="{{ route('admin.vendor-rankings.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.vendor-rankings.*')]) @if(request()->routeIs('admin.vendor-rankings.*')) aria-current="page" @endif><x-icon name="chart" size="15"/><span>{{ __('performance.rankings.title') }}</span></a>
        @endcan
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
 @canany(['admin.view', 'permissions.manage', 'homepage.manage', 'admin.subscriptions', 'admin.orders'])
  @php($websiteSettingsOpen = request()->routeIs('admin.homepage.index', 'admin.help.*'))
  @php($settingsOpen = $websiteSettingsOpen || request()->routeIs('admin.settings.*', 'admin.platform-roles.*', 'admin.pricing.*', 'admin.orders.reminders', 'admin.orders.reminders.*'))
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
        @php($warehousePage = in_array($page, ['warehouse', 'locations', 'cities', 'shipping-companies'], true))
        @php($settingsRoute = 'admin.settings.'.$page)
        @php($settingsPageActive = request()->routeIs($warehousePage ? $settingsRoute.'.*' : $settingsRoute))
        <a href="{{ route($warehousePage ? $settingsRoute.'.index' : $settingsRoute) }}" @class(['admin-subnav-link', 'active' => $settingsPageActive]) @if($settingsPageActive) aria-current="page" @endif><x-icon :name="$icon" size="15"/><span>{{ __('admin-modules.pages.'.$page) }}</span></a>
       @endcan
      @endforeach
      @can('admin.orders')
       @php($remindersActive = request()->routeIs('admin.orders.reminders', 'admin.orders.reminders.*'))
       <a href="{{ route('admin.orders.reminders') }}" @class(['admin-subnav-link', 'active' => $remindersActive]) @if($remindersActive) aria-current="page" @endif><x-icon name="clock" size="15"/><span>{{ __('procurement.title') }}
        @if($pendingProcurements) ({{ $pendingProcurements }}) @endif</span></a>
      @endcan
      @can('admin.subscriptions')
       <a href="{{ route('admin.pricing.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('admin.pricing.*')]) @if(request()->routeIs('admin.pricing.*')) aria-current="page" @endif><x-icon name="wallet" size="15"/><span>{{ __('dashboard.public_pricing') }}</span></a>
       @php($paymentMethodsActive = request()->routeIs('admin.settings.payment-methods.*'))
       <a href="{{ route('admin.settings.payment-methods.index') }}" @class(['admin-subnav-link', 'active' => $paymentMethodsActive]) @if($paymentMethodsActive) aria-current="page" @endif><x-icon name="card" size="15"/><span>{{ __('payments.title') }}</span></a>
       @php($discountCodesActive = request()->routeIs('admin.settings.discount-codes.*'))
       <a href="{{ route('admin.settings.discount-codes.index') }}" @class(['admin-subnav-link', 'active' => $discountCodesActive]) @if($discountCodesActive) aria-current="page" @endif><x-icon name="spark" size="15"/><span>{{ __('payments.codes') }}</span></a>
      @endcan
      @can('homepage.manage')
      @php($marketplaceBannersActive = request()->routeIs('admin.settings.marketplace-banners.*'))
      <a href="{{ route('admin.settings.marketplace-banners.index') }}" @class(['admin-subnav-link', 'active' => $marketplaceBannersActive]) @if($marketplaceBannersActive) aria-current="page" @endif><x-icon name="image" size="15"/><span>{{ __('marketplace-banners.title') }}</span></a>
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

