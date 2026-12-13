{{-- Couriers only collect pickups: keep their navigation to what they can use. --}}
<nav class="side-nav" aria-label="{{ __('pickups.driver') }}">
    <a href="{{ route('pickups.index') }}" @class(['nav-link', 'active' => request()->routeIs('pickups.*')]) @if(request()->routeIs('pickups.*')) aria-current="page" @endif>
        <x-icon name="truck"/><span>{{ __('pickups.my_pickups') }}</span>
    </a>
    <a href="{{ route('notifications') }}" @class(['nav-link', 'active' => request()->routeIs('notifications')]) @if(request()->routeIs('notifications')) aria-current="page" @endif>
        <x-icon name="bell"/><span>{{ __('inbox.title') }}</span>
    </a>
    <a href="{{ route('admin.account-settings') }}" @class(['nav-link', 'active' => request()->routeIs('admin.account-settings*')]) @if(request()->routeIs('admin.account-settings*')) aria-current="page" @endif>
        <x-icon name="settings"/><span>{{ __('dashboard.settings') }}</span>
    </a>
</nav>
