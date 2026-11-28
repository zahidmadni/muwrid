@extends('layouts.admin')
@section('title', __('Platform overview'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
@endpush
@push('scripts')
    @vite('resources/js/admin-dashboard.js')
@endpush
@section('content')
    <div id="admin-dashboard" data-url="{{ $dataUrl }}"></div>
    <script id="admin-dashboard-data" type="application/json">@json($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
    <noscript><p class="panel panel-body">{{ __('Enable JavaScript to view the live business dashboard.') }}</p></noscript>
@endsection
