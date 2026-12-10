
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


<nav class="side-nav" aria-label="Operations">
    @foreach (['All Requests', 'Pending Response', 'Preparing Orders', 'Change Requests', 'Ready for Pickup', 'Order History'] as $label)
        <span class="nav-link buyer-nav-disabled" aria-disabled="true">
            <x-icon name="box" />
            <span>{{ $label }}</span>
        </span>
    @endforeach

    <span class="nav-link buyer-nav-disabled" aria-disabled="true">
        <x-icon name="truck" />
        <span>Pickups</span>
    </span>
    <span class="nav-link buyer-nav-disabled" aria-disabled="true">
        <x-icon name="transfer" />
        <span>Returns &amp; Replacements</span>
    </span>
</nav>


<nav class="side-nav" aria-label="Insights">
    <span class="nav-link buyer-nav-disabled" aria-disabled="true">
        <x-icon name="chart" />
        <span>Performance</span>
    </span>
    <span class="nav-link buyer-nav-disabled" aria-disabled="true">
        <x-icon name="file" />
        <span>Reports</span>
    </span>
</nav>


<nav class="side-nav" aria-label="Management">
    @if ($vendorRole === 'admin')
        <span class="nav-link buyer-nav-disabled" aria-disabled="true">
            <x-icon name="users" />
            <span>Team Management</span>
        </span>
    @endif

    <a href="{{ route('admin.catalogue.notifications') }}" @class(['nav-link', 'active' => request()->routeIs('admin.catalogue.notifications')])>
        <x-icon name="message" />
        <span>Notifications</span>
    </a>
    <a href="{{ route('settings') }}" @class(['nav-link', 'active' => request()->routeIs('settings*')])>
        <x-icon name="settings" />
        <span>{{ __('dashboard.settings') }}</span>
    </a>
</nav>
