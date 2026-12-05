@php($signedIn = auth()->check())
<a href="{{ route($signedIn ? 'dashboard' : 'home') }}" class="brand" aria-label="{{ $signedIn ? __('dashboard.dashboard') : __('Mawrid home') }}">
    <img src="{{ asset('logo2.webp') }}" alt="" width="144" height="48">
</a>
