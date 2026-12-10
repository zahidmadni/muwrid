@if (auth()->user()->canAccessPlatform())
    <a href="{{ route('dashboard') }}" class="admin-switch-link">
        <x-icon name="shield" size="17" />
        {{ __('dashboard.platform_administration') }}
        <x-icon name="arrow" size="14" />
    </a>
@endif

<div class="buyer-navigation">
    <nav class="side-nav buyer-side-nav" aria-label="{{ __('dashboard.buyer_workspace_navigation') }}">
        @php($buyerMenu = [
            ['grid', 'Dashboard', 'workspace.overview', 'view dashboard'],
            ['bag', 'Marketplace', 'marketplace', 'browse marketplace'],
            ['box', 'Orders', 'orders', 'view dashboard'],
            ['file', 'RFQ', null, null],
            ['file', 'Quotations', null, null],
            ['check', 'Approvals', null, null],
            ['wallet', 'Invoices & Wallet', 'subscription', null],
            ['calendar', 'Schedules', null, null],
            ['building', 'Company Management', 'settings', null],
            ['file', 'Company Pricelist & Catalogues', null, null],
            ['file', 'Contracts', null, null],
            ['box', 'Storage / SmartStock', null, null],
            ['chart', 'Reports & Analytics', null, null],
            ['help', 'Support', 'help', null],
        ])

        @foreach ($buyerMenu as [$icon, $label, $destination, $permission])
            @continue($permission && auth()->user()->cannot($permission))

            @if ($destination)
                @php($navUrl = $destination === 'help' ? route('help', ['siteLocale' => app()->getLocale()]) : route($destination))
                @php($active = request()->routeIs($destination, $destination.'.*') || ($destination === 'orders' && request()->routeIs('buyer.orders.*')))
                @php($navLabel = __('dashboard.'.\Illuminate\Support\Str::slug($label, '_')))

                <a href="{{ $navUrl }}" @class(['nav-link', 'active' => $active]) title="{{ $navLabel }}" aria-label="{{ $navLabel }}" @if ($active) aria-current="page" @endif>
                    <x-icon :name="$icon" />
                    <span>{{ $navLabel }}</span>
                </a>
            @else
                <span class="nav-link buyer-nav-disabled" aria-disabled="true" title="{{ __('dashboard.this_workspace_area_is_not_available_yet') }}">
                    <x-icon :name="$icon" />
                    <span>{{ __('dashboard.' . \Illuminate\Support\Str::slug($label, '_')) }}</span>
                    <span class="buyer-nav-soon">{{ __('dashboard.soon') }}</span>
                </span>
            @endif
        @endforeach
    </nav>
</div>

<div class="sidebar-bottom">
    @if ($account->company?->onTrial())
        <div class="trial-card">
            <span class="trial-icon"><x-icon name="spark" /></span>
            <strong>{{ __('dashboard.a_smarter_way_to_buy') }}</strong>
            <p>{{ __('dashboard.you_have_value1_days_left_in_your_free_trial', ['value1' => $account->company->trialDaysRemaining()]) }}</p>
            <a href="{{ route('subscription') }}" class="btn btn-white btn-block">
                {{ __('dashboard.explore_plans') }}
                <x-icon name="arrow" size="16" />
            </a>
        </div>
    @endif

    <x-sidebar-account :$account :$roleLabel :settings-url="route('settings')" />
</div>
