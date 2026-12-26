@extends('layouts.admin')
@section('title', __('my-list.title').' · '.$buyer->name)

@push('scripts')
    @vite('resources/js/admin-buyer-prices.js')
@endpush

@section('content')
<x-success-toast template />
<div id="admin-buyer-prices"><noscript>{{ __('catalog.javascript_required') }}</noscript></div>
<script type="application/json" id="admin-buyer-prices-data">{!! \Illuminate\Support\Js::encode($config) !!}</script>
@endsection
