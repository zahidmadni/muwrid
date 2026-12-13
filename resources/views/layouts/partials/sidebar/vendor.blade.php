
    @php($catalogOpen = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.brands.*', 'admin.units.*', 'admin.barcodes.*', 'admin.promotional-offers.*', 'admin.catalogue.*'))
    <div>
        <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $catalogOpen]) data-nav-disclosure aria-controls="catalog-subnav" aria-expanded="{{ $catalogOpen ? 'true' : 'false' }}"><x-icon name="bag"/><span>{{ __('catalog.products_and_services') }}</span><x-icon class="admin-nav-chevron" name="chevron" size="15"/></button>
        <div class="admin-subnav-panel" id="catalog-subnav" @unless($catalogOpen) inert @endunless>
            <div class="admin-subnav-clip">
                <div class="admin-subnav" aria-label="{{ __('catalog.products_and_services') }}">

                    @php($productsActive = request()->routeIs('admin.products.*', 'admin.catalogue.products', 'admin.catalogue.create', 'admin.catalogue.edit'))
                    <a href="{{ route('admin.catalogue.products') }}" @class(['admin-subnav-link', 'active' => $productsActive]) @if($productsActive) aria-current="page" @endif>
                        <x-icon name="box" size="15"/>
                        <span>{{ __('catalog.all_products') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>


    <div>
        @php($ordersOpen = request()->routeIs('orders', 'orders.show', 'pickups.*'))
        <button type="button" @class(['nav-link', 'admin-nav-toggle', 'active' => $ordersOpen]) data-nav-disclosure aria-controls="vendor-orders-subnav" aria-expanded="{{ $ordersOpen ? 'true' : 'false' }}">
            <x-icon name="box"/>
            <span>{{ __('dashboard.orders') }}</span>
            <x-icon class="admin-nav-chevron" name="chevron" size="15"/>
        </button>
        <div class="admin-subnav-panel" id="vendor-orders-subnav" @unless($ordersOpen) inert @endunless>
            <div class="admin-subnav-clip">
                <div class="admin-subnav" aria-label="{{ __('dashboard.orders') }}">
                    @foreach (['all' => 'layers', 'pending' => 'clock', 'preparing' => 'box', 'changes' => 'pencil', 'ready' => 'check', 'history' => 'calendar'] as $key => $icon)
                        @php($activeOrderQueue = $ordersOpen && ! request()->routeIs('pickups.*') && request()->query('queue', 'all') === $key)
                        <a href="{{ route('orders', ['queue' => $key === 'all' ? null : $key]) }}" @class(['admin-subnav-link', 'active' => $activeOrderQueue]) @if($activeOrderQueue) aria-current="page" @endif>
                            <x-icon :name="$icon" size="15"/>
                            <span>{{ __('vendors.order_menu.'.$key) }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('pickups.index') }}" @class(['admin-subnav-link', 'active' => request()->routeIs('pickups.*')]) @if(request()->routeIs('pickups.*')) aria-current="page" @endif>
                        <x-icon name="truck" size="15"/>
                        <span>{{ __('pickups.title') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('vendor-returns.index') }}" @class(['nav-link', 'active' => request()->routeIs('vendor-returns.*')]) @if(request()->routeIs('vendor-returns.*')) aria-current="page" @endif>
        <x-icon name="transfer" />
        <span>{{ __('vendors.order_menu.returns') }}</span>
    </a>

    <span class="nav-link buyer-nav-disabled" aria-disabled="true">
        <x-icon name="file" />
        <span>Reports</span>
    </span>

    @if ($vendorRole === 'admin')
        <span class="nav-link buyer-nav-disabled" aria-disabled="true">
            <x-icon name="users" />
            <span>Team Management</span>
        </span>
    @endif

    <a href="{{ route('notifications') }}" @class(['nav-link', 'active' => request()->routeIs('notifications')])>
        <x-icon name="message"/>
        <span>{{ __('inbox.title') }}
        @if($pendingProcurements) ({{ $pendingProcurements }}) @endif</span>
    </a>
    <a href="{{ route('settings') }}" @class(['nav-link', 'active' => request()->routeIs('settings*')])>
        <x-icon name="settings" />
        <span>{{ __('dashboard.settings') }}</span>
    </a>
