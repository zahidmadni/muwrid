@extends('layouts.admin')
@section('title', __('admin-modules.pages.'.$section))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-warehouse-form.css') }}?v={{ filemtime(public_path('css/admin-warehouse-form.css')) }}">
@endpush

@push('scripts')
    @vite('resources/js/admin-warehouse.js')
@endpush

@section('content')
<div class="page-heading">
    <h2>{{ __('admin-modules.pages.'.$section) }}</h2>
</div>
<div id="admin-warehouse">
    <noscript>{{ __('catalog.javascript_required') }}</noscript>
</div>
<x-success-toast template />
@php
    $definitions = match ($section) {
        'locations' => [
            'columns' => ['name' => 'name', 'code' => 'code', 'warehouse' => 'warehouse_name'],
            'filterFields' => [
                ['key' => 'warehouse_id', 'options' => 'warehouses', 'label' => 'locations_column', 'all' => 'all_warehouses'],
            ],
            'formFields' => [
                ['key' => 'name', 'label' => 'name', 'max' => 160, 'required' => true],
                ['key' => 'code', 'label' => 'code', 'max' => 40, 'required' => true],
                ['key' => 'warehouse_id', 'label' => 'locations_column', 'options' => 'warehouses', 'placeholder' => 'select_warehouse', 'required' => true],
            ],
        ],
        'cities' => [
            'columns' => ['name' => 'name', 'name_ar' => 'name_ar', 'code' => 'code', 'country' => 'country_name', 'region' => 'region'],
            'filterFields' => [
                ['key' => 'country_id', 'options' => 'countries', 'label' => 'country', 'all' => 'all_countries'],
            ],
            'formFields' => [
                ['key' => 'name_en', 'label' => 'name_en', 'max' => 255, 'dir' => 'ltr', 'required' => true],
                ['key' => 'name_ar', 'label' => 'name_ar', 'max' => 255, 'dir' => 'rtl', 'required' => true],
                ['key' => 'code', 'label' => 'code', 'max' => 32, 'required' => true],
                ['key' => 'country_id', 'label' => 'country', 'options' => 'countries', 'placeholder' => 'choose_country', 'required' => true],
                ['key' => 'region_en', 'label' => 'region_en', 'max' => 255, 'dir' => 'ltr'],
                ['key' => 'region_ar', 'label' => 'region_ar', 'max' => 255, 'dir' => 'rtl'],
            ],
        ],
        'shipping-companies' => [
            'columns' => ['name' => 'name', 'name_ar' => 'name_ar', 'code' => 'code', 'tracking_url' => 'tracking_url'],
            'filterFields' => [],
            'formFields' => [
                ['key' => 'name_en', 'label' => 'name_en', 'max' => 255, 'dir' => 'ltr', 'required' => true],
                ['key' => 'name_ar', 'label' => 'name_ar', 'max' => 255, 'dir' => 'rtl', 'required' => true],
                ['key' => 'code', 'label' => 'code', 'max' => 32, 'dir' => 'ltr', 'required' => true],
                ['key' => 'tracking_url', 'label' => 'tracking_url_pattern', 'max' => 500, 'dir' => 'ltr'],
            ],
        ],
        default => [
            'columns' => [
                'name' => 'name', 'code' => 'code', 'contact_person' => 'contact_person', 'email' => 'email',
                'contact_mobile' => 'contact_mobile', 'address' => 'address', 'city' => 'city_name', 'country' => 'country_name',
            ],
            'filterFields' => [
                ['key' => 'country_id', 'options' => 'countries', 'label' => 'country', 'all' => 'all_countries'],
                ['key' => 'city_id', 'options' => 'cities', 'label' => 'city', 'all' => 'all_cities', 'dependsOn' => 'country_id'],
            ],
        ],
    };
    $warehouseConfig = [
        ...$definitions,
        'section' => $section,
        'editor' => $editor,
        'csrf' => csrf_token(),
        'canManage' => auth()->user()->can('permissions.manage'),
        'urls' => [
            'index' => route('admin.settings.'.$section.'.index'),
            'options' => route('admin.settings.'.$section.'.options'),
            'warehouseCreate' => $section === 'locations' ? route('admin.settings.warehouse.create') : null,
        ],
        'labels' => [
            ...__('warehousing'),
            'title' => __('admin-modules.pages.'.$section),
            'empty' => __('warehousing.empty_'.$section),
            'no_matches' => __('warehousing.no_matches'.($section === 'warehouse' ? '' : '_'.$section)),
            'edit_record' => __('warehousing.edit_'.$section),
            'table_name' => __(
                match ($section) {
                    'locations' => 'warehousing.location_name',
                    'cities', 'shipping-companies' => 'warehousing.name_en',
                    default => 'warehousing.table_name',
                }
            ),
            'table_code' => __($section === 'warehouse' ? 'warehousing.table_code' : 'warehousing.code'),
            'active' => __('dashboard.active'),
            'inactive' => __('dashboard.inactive'),
            'status' => __('dashboard.status'),
            'all_statuses' => __('dashboard.all_statuses'),
            'actions' => __('dashboard.actions'),
            'edit' => __('dashboard.edit'),
            'delete' => __('dashboard.delete'),
            'close' => __('dashboard.close'),
            'reset' => __('dashboard.reset'),
            'previous' => __('catalog.previous'),
            'next' => __('catalog.next'),
            'loading' => __('catalog.loading'),
            'retry' => __('catalog.retry'),
            'session_expired' => __('catalog.session_expired'),
            'forbidden' => __('catalog.forbidden'),
            'request_error' => __('catalog.request_error'),
        ],
        'icons' => collect(['plus', 'sort', 'pencil', 'trash', 'close', 'check'])->mapWithKeys(
            fn ($name) => [$name => \Illuminate\Support\Facades\Blade::render('<x-icon :name="$name" size="16"/>', ['name' => $name])],
        ),
    ];
@endphp
<script type="application/json" id="admin-warehouse-data">{!! \Illuminate\Support\Js::encode($warehouseConfig) !!}</script>
@endsection
