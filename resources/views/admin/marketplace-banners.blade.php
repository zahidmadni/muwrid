@extends('layouts.admin')
@section('title', __('marketplace-banners.title'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-warehouse-form.css') }}?v={{ filemtime(public_path('css/admin-warehouse-form.css')) }}">
@endpush

@push('scripts')
    @vite('resources/js/admin-marketplace-banners.js')
@endpush

@section('content')
<div class="page-heading">
    <h2>{{ __('marketplace-banners.title') }}</h2>
</div>
<div id="admin-marketplace-banners">
    <noscript>{{ __('catalog.javascript_required') }}</noscript>
</div>
<x-success-toast template />
@php
    $bannerConfig = [
        'banners' => $banners,
        'csrf' => csrf_token(),
        'locale' => app()->getLocale(),
        'url' => route('admin.settings.marketplace-banners.index'),
        'labels' => [
            ...__('marketplace-banners'),
            'status' => __('dashboard.status'),
            'actions' => __('dashboard.actions'),
            'edit' => __('dashboard.edit'),
            'delete' => __('dashboard.delete'),
            'close' => __('dashboard.close'),
            'session_expired' => __('catalog.session_expired'),
            'forbidden' => __('catalog.forbidden'),
            'request_error' => __('catalog.request_error'),
        ],
        'icons' => collect(['plus', 'pencil', 'trash', 'close', 'check', 'chevron', 'image'])->mapWithKeys(
            fn ($name) => [$name => \Illuminate\Support\Facades\Blade::render('<x-icon :name="$name" size="16"/>', ['name' => $name])],
        ),
    ];
@endphp
<script type="application/json" id="admin-marketplace-banners-data">{!! \Illuminate\Support\Js::encode($bannerConfig) !!}</script>
@endsection
