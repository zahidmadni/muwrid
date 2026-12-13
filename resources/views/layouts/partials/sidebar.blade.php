<div class="sidebar-overlay" data-sidebar-close></div>
<aside @class(['sidebar', 'workspace-sidebar' => ! $platformArea && ! $buyerArea && ! $vendorArea, 'buyer-sidebar' => $buyerArea || $vendorArea]) id="sidebar">
    <div class="sidebar-brand">
        <x-logo />
        <button class="icon-button mobile-only" data-sidebar-close aria-label="{{ __('dashboard.close_navigation') }}">
            <x-icon name="close" />
        </button>
    </div>

    @if ($courierArea ?? false)
        @include('layouts.partials.sidebar.courier')
    @elseif ($platformArea)
        <nav class="side-nav">
            <a href="{{ route('dashboard') }}" title="{{ __('dashboard.overview') }}" aria-label="{{ __('dashboard.overview') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                <x-icon name="grid"/><span>{{ __('dashboard.overview') }}</span>
            </a>
        @include('layouts.partials.sidebar.admin')
        </nav>
    @elseif ($vendorArea)
        <nav class="side-nav">
            <a href="{{ route('dashboard') }}" title="{{ __('dashboard.overview') }}" aria-label="{{ __('dashboard.overview') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                <x-icon name="grid"/><span>{{ __('dashboard.overview') }}</span>
            </a>
        @include('layouts.partials.sidebar.vendor')
        </nav>
    @elseif ($buyerArea)
        @include('layouts.partials.sidebar.buyer')
    @else
        @include('layouts.partials.sidebar.workspace')
    @endif


    @if ($platformArea || $vendorArea)
        <div class="sidebar-bottom"><x-sidebar-account :$account :$roleLabel :settings-url="route('admin.account-settings')"/></div>
    @endif
</aside>
