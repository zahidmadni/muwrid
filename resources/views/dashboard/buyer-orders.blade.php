@extends('layouts.app')

@section('title', __('buyer-orders.title'))

@push('scripts')
    @vite('resources/js/buyer-orders.js')
@endpush

@section('content')
    <div id="buyer-orders">
        <div class="panel panel-body" role="status">{{ __('buyer-orders.loading') }}</div>
    </div>
    <script type="application/json" id="buyer-orders-config">{!! \Illuminate\Support\Js::encode($config) !!}</script>
    <noscript><p>{{ __('buyer-orders.javascript_required') }}</p></noscript>
@endsection
