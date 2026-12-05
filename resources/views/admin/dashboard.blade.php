@extends('layouts.admin')
@section('title', __('dashboard.platform_overview'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
@endpush
@push('scripts')
    @vite('resources/js/admin-dashboard.js')
@endpush
@section('content')
    <div id="admin-dashboard" data-url="{{ $dataUrl }}" data-riyal-symbol="{{ asset('images/saudi-riyal.svg') }}" data-currency-label="{{ __('catalog.saudi_riyal') }}"></div>
    <script id="admin-dashboard-data" type="application/json">@json($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    <noscript><p class="panel panel-body">{{ __('dashboard.enable_javascript_to_view_the_live_business_dashboard') }}</p></noscript>
@endsection
