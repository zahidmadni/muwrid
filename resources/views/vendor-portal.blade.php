@extends('layouts.app')
@section('title', __('vendors.portal'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
@endpush
@push('scripts')
    @vite('resources/js/admin-dashboard.js')
@endpush
@section('content')
<div class="business-dashboard vendor-overview">
    <header class="bd-header">
        <div>
            <span class="bd-kicker"><i class="bd-kicker-mark"></i>{{ __('vendors.portal') }} · {{ __('vendors.role_'.$vendorRole) }}</span>
            <h1>{{ app()->getLocale() === 'ar' ? $vendor->name_ar : $vendor->name_en }}</h1>
        </div>
        <a class="text-link" href="{{ route('admin.catalogue.products') }}">{{ __('catalog.all_products') }} ({{ number_format($products) }}) <x-icon name="arrow" size="16"/></a>
    </header>
    <div id="admin-dashboard" data-url="" data-riyal-symbol="{{ asset('images/saudi-riyal.svg') }}" data-currency-label="{{ __('catalog.saudi_riyal') }}"></div>
    <script id="admin-dashboard-data" type="application/json">@json($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    <div class="bd-fulfillment-row">
        <section class="bd-panel bd-recent-orders">
            <div class="bd-panel-heading"><h2>{{ __('dashboard.recent_orders') }}</h2>
                <form class="bd-period-control" aria-label="{{ __('dashboard.recent_orders') }}" method="get">
                    @foreach([7, 30, 90] as $period)
                        <button name="days" value="{{ $period }}" @class(['active' => $period === $days]) aria-pressed="{{ $period === $days ? 'true' : 'false' }}">{{ __('vendor-dashboard.days', ['count' => $period]) }}</button>
                    @endforeach
                </form>
            </div>
            <div class="bd-recent-table-wrap">
                <table class="bd-recent-table">
                    <thead><tr>
                        @foreach(['order', 'date', 'status', 'amount'] as $column)
                            <th>{{ __('dashboard.'.$column) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                    @forelse($recent as $order)
                        <tr>
                            <td><a class="text-link" href="{{ route('orders.show', $order->id) }}"><bdi>{{ $order->number }}</bdi></a></td>
                            <td>{{ Illuminate\Support\Carbon::parse($order->created_at)->translatedFormat('d M Y') }}</td>
                            <td><span class="pill {{ $order->status }}">{{ match ($order->status) { 'ready_for_pickup' => __('vendors.order_menu.ready'), 'warehouse_delivered' => __('vendors.warehouse_delivered'), 'warehouse_received' => __('vendors.warehouse_received'), default => __(ucfirst($order->status)) } }}</span></td>
                            <td>@if($order->amount === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount :amount="$order->amount/100" :decimals="2"/>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('vendor-dashboard.empty') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div id="vendor-best-sellers" style="min-width:0"></div>
    </div>
</div>
@endsection
