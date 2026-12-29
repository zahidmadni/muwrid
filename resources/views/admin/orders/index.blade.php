@extends('layouts.admin')
@section('title', __('order-workspace.title'))

@push('scripts')
    @vite('resources/js/admin-orders.js')
@endpush

@section('content')
<x-success-toast template />
<div id="admin-orders-workspace">
    <p role="status">{{ __('order-workspace.loading') }}</p>
    <noscript>{{ __('catalog.javascript_required') }}</noscript>
</div>
<script type="application/json" id="admin-orders-config">{!! \Illuminate\Support\Js::encode([
    'labels' => [...__('order-workspace'), 'import' => __('order-import.button'), 'create' => __('order-create.button'), 'activity' => __('order-activity'), 'activity_url' => auth()->user()->can('admin.orders') ? route('admin.orders.activity') : null],
    'import' => auth()->user()->can('admin.orders') ? [
        'labels' => __('order-import'),
        'locale' => app()->getLocale(),
        'timezone' => config('app.timezone'),
        'csrf' => csrf_token(),
        'companies' => $companies,
        'columns' => \App\Services\AdminOrderImport::COLUMNS,
        'required' => \App\Services\AdminOrderImport::REQUIRED,
        'orderFields' => \App\Services\AdminOrderImport::ORDER_FIELDS,
        'warehouses' => \App\Models\Warehouse::where('active', true)->orderBy('name')->get(['code', 'name']),
        'urls' => [
            'template' => route('admin.orders.import.template'),
            'buyers' => route('admin.orders.import.buyers'),
            'products' => route('admin.orders.import.products'),
            'preview' => route('admin.orders.import.preview'),
            'validate' => route('admin.orders.import.validate'),
            'submit' => route('admin.orders.import'),
        ],
    ] : null,
    'create' => auth()->user()->can('admin.orders') ? [
        'labels' => __('order-create'),
        'locale' => app()->getLocale(),
        'timezone' => config('app.timezone'),
        'csrf' => csrf_token(),
        'companies' => $companies,
        'currency' => asset('images/saudi-riyal.svg'),
        'warehouses' => \App\Models\Warehouse::where('active', true)->orderBy('name')->get(['code', 'name']),
        'urls' => [
            'buyers' => route('admin.orders.import.buyers'),
            'products' => route('admin.orders.import.products'),
            'validate' => route('admin.orders.import.validate'),
            'submit' => route('admin.orders.import'),
            'reference' => route('admin.orders.import.reference'),
        ],
    ] : null,
    'locale' => app()->getLocale(),
    'timezone' => config('app.timezone'),
    'user' => auth()->id(),
    'csrf' => csrf_token(),
    'filters' => $filters,
    'companies' => $companies,
    'currency' => asset('images/saudi-riyal.svg'),
    'urls' => [
        'index' => route('admin.orders.index'),
        'bulk' => route('admin.orders.bulk'),
        'export' => route('admin.orders.export'),
    ],
]) !!}</script>
@endsection
