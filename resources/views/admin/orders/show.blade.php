@extends('layouts.admin')
@section('title', __('dashboard.order_details'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/procurement-actions.css') }}?v={{ filemtime(public_path('css/procurement-actions.css')) }}">
@endpush
@push('scripts')
    @vite('resources/js/admin-order-details.js')
@endpush

@section('content')
<div id="admin-order-details">
    <div class="page-heading">
        <div>
            <a class="text-link" href="{{ route('admin.orders.index') }}">{{ __('order-workspace.all_orders') }}</a>
            <h1><bdi>{{ $order->number }}</bdi></h1>
            @if ($order->reference)
                <p class="muted">{{ __('order-workspace.reference') }} <bdi>{{ $order->reference }}</bdi></p>
            @endif
            @if ($order->source)
                <p class="muted">
                    {{ __('order-activity.source.'.$order->source) }}@if ($order->creator) {{ __('order-activity.by', ['name' => $order->creator->name]) }}@endif
                    @if ($order->import_file) · {{ __('order-activity.from_file', ['file' => $order->import_file]) }}@endif
                    @can('admin.orders') · <a class="text-link" href="{{ route('admin.orders.activity', $order->import_batch ? ['batch' => $order->import_batch] : ['q' => $order->number]) }}">{{ __('order-activity.view_activity') }}</a>@endcan
                </p>
            @endif
        </div>
        <span class="pill {{ $order->status }}">{{ __(ucfirst($order->status)) }}</span>
    </div>
    <p role="status">{{ __('buyer-order-details.loading') }}</p>
    <noscript>{{ __('catalog.javascript_required') }}</noscript>
</div>
@include('admin.orders.stock-split')
@include('admin.orders.outbound')
@can('admin.orders')
    @include('admin.orders.sourcing')
@endcan
<script type="application/json" id="admin-order-details-config">{!! \Illuminate\Support\Js::encode([
    'labels' => array_replace(__('buyer-order-details'), [
        'vat' => __('dashboard.vat_15'),
        'line_total' => __('dashboard.total'),
        'delivery_charges' => __('order-create.delivery_charges'),
    ]),
    'workspace' => __('order-workspace'),
    'details' => [...__('admin-order-details'), 'edited' => __('order-edit.log.title')],
    'payments' => \Illuminate\Support\Arr::only(__('order-create'), ['paid', 'credit', 'cash', 'pos', 'bank_transfer', 'payment_within', 'receiver_name']),
    'edit' => auth()->user()->can('admin.orders') ? [
        'labels' => array_replace(__('order-create'), \Illuminate\Support\Arr::except(__('order-edit'), 'log')),
        'locale' => app()->getLocale(),
        'timezone' => config('app.timezone'),
        'csrf' => csrf_token(),
        'companies' => [],
        'currency' => asset('images/saudi-riyal.svg'),
        'urls' => [
            'products' => route('admin.orders.import.products'),
            'reference' => route('admin.orders.import.reference'),
            'save' => route('admin.orders.edit', $order),
        ],
    ] : null,
    'itemCount' => trans_choice('admin-order-details.item_count', $order->items->count()),
    'buyer' => ['email' => $order->user?->email, 'mobile' => $order->user?->mobile],
    'locale' => app()->getLocale(),
    'timezone' => config('app.timezone'),
    'csrf' => csrf_token(),
    'currency' => asset('images/saudi-riyal.svg'),
    'currencyLabel' => __('SAR'),
    'canUpdate' => auth()->user()->can('deliver-orders'),
    'urls' => [
        'index' => route('admin.orders.index'),
        'show' => route('admin.orders.show', $order),
        'update' => route('admin.orders.update', $order),
        'print' => route('admin.orders.show', [$order, 'print' => 1, 'dialog' => 1]),
        'company' => $order->company && auth()->user()->can('admin.subscriptions')
            ? route('admin.subscriptions.edit', $order->company)
            : null,
    ],
]) !!}</script>
@endsection
