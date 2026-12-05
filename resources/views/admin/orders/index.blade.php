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
    'labels' => __('order-workspace'),
    'locale' => app()->getLocale(),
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
