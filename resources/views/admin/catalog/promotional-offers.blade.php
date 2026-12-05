@extends('layouts.admin')
@section('title', __('promotional-offers.title'))

@push('scripts')
    @vite('resources/js/promotional-offers.js')
@endpush

@section('content')
<div id="promotion-workspace"><p class="panel-body">{{ __('promotional-offers.loading') }}</p></div>
<script id="promotion-config" type="application/json">{!! \Illuminate\Support\Js::encode($config) !!}</script>
@endsection
