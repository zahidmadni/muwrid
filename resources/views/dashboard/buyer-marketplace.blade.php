@extends('layouts.app')

@section('title', $config['product']['name'] ?? __('buyer-marketplace.title'))

@push('scripts')
    @vite('resources/js/buyer-marketplace.js')
@endpush

@section('content')
    <div id="buyer-marketplace">
        <div class="panel panel-body" role="status">{{ __('buyer-marketplace.loading') }}</div>
    </div>
    <script type="application/json" id="buyer-marketplace-config">{!! \Illuminate\Support\Js::encode($config) !!}</script>
    <noscript><p>{{ __('buyer-orders.javascript_required') }}</p></noscript>
@endsection
