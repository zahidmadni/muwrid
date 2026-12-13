@if (auth()->user()->canAccessPlatform())
    <a href="{{ route('dashboard') }}" class="admin-switch-link">
        <x-icon name="shield" size="17" />
        {{ __('dashboard.platform_administration') }}
        <x-icon name="arrow" size="14" />
    </a>
@endif

<div class="nav-label">{{ __('dashboard.workspace') }}</div>
<nav class="side-nav">
    @foreach ([['dashboard', 'grid', 'Overview', 'view dashboard'], ['marketplace', 'bag', 'Marketplace', 'browse marketplace'], ['orders', 'box', 'Orders', 'view dashboard'], ['team', 'users', 'Team members', 'manage team'], ['roles', 'shield', 'Roles & permissions', 'manage roles']] as [$route, $icon, $label, $permission])
        @php($navRoute = $route === 'dashboard' && auth()->user()->canAccessPlatform() ? 'workspace.overview' : $route)
        @can($permission)
            <a href="{{ route($navRoute) }}" @class(['nav-link', 'active' => request()->routeIs($navRoute, $navRoute.'.*')])>
                <x-icon :name="$icon" />
                <span>{{ __('dashboard.' . \Illuminate\Support\Str::slug($label, '_')) }}</span>
                @if ($route === 'marketplace')<span class="nav-new">{{ __('dashboard.new') }}</span>@endif
            </a>
        @endcan
    @endforeach
</nav>

<div class="nav-label">{{ __('dashboard.manage') }}</div>
<nav class="side-nav">
    <a href="{{ route('subscription') }}" @class(['nav-link', 'active' => request()->routeIs('subscription*')])><x-icon name="card" /><span>{{ __('dashboard.subscription') }}</span></a>
    <a href="{{ route('settings') }}" @class(['nav-link', 'active' => request()->routeIs('settings*')])><x-icon name="settings" /><span>{{ __('dashboard.settings') }}</span></a>
</nav>

<div class="sidebar-bottom">
    @if ($account->company?->onTrial())
        <div class="trial-card">
            <span class="trial-icon"><x-icon name="spark" /></span>
            <strong>{{ __('dashboard.a_smarter_way_to_buy') }}</strong>
            <p>{{ __('dashboard.you_have_value1_days_left_in_your_free_trial', ['value1' => $account->company->trialDaysRemaining()]) }}</p>
            <a href="{{ route('subscription') }}" class="btn btn-white btn-block">{{ __('dashboard.explore_plans') }} <x-icon name="arrow" size="16" /></a>
        </div>
    @endif
    @if (false)
        <x-sidebar-account :$account :$roleLabel :settings-url="route('settings')" />
    @else
        <div class="sidebar-profile">
            <span class="avatar"><x-user-avatar :user="auth()->user()"/></span>
            <div><strong>{{ auth()->user()->name }}</strong><small>{{ $roleLabel }}</small></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" title="{{ __('dashboard.sign_out') }}" aria-label="{{ __('dashboard.sign_out') }}"><x-icon name="logout" size="18" /></button></form>
        </div>
    @endif
</div>
