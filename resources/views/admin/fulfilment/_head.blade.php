{{-- Shared header and tabs for the outbound pages. --}}
<header class="pk-hero">
    <span class="pk-hero-icon"><x-icon name="{{ $icon }}"/></span>
    <div class="pk-hero-copy">
        <h1>{{ $title }} @isset($count)<span class="pk-count">{{ $count }}</span>@endisset</h1>
        <p class="grn-sub">{{ $subtitle }}</p>
    </div>
</header>
<nav class="ob-tabs" aria-label="{{ __('fulfilment.outbound') }}">
    @can('pick-orders')
        <a href="{{ route('admin.outbound.picking') }}" @class(['active' => request()->routeIs('admin.outbound.picking*')])>{{ __('fulfilment.picking') }}</a>
        <a href="{{ route('admin.outbound.packing') }}" @class(['active' => request()->routeIs('admin.outbound.packing*')])>{{ __('fulfilment.packing') }}</a>
    @endcan
    @can('manage-deliveries')
        <a href="{{ route('admin.outbound.deliveries') }}" @class(['active' => request()->routeIs('admin.outbound.deliveries*')])>{{ __('fulfilment.deliveries') }}</a>
    @endcan
</nav>
