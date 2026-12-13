@extends('layouts.app')

@section('title', $order->number.' · '.__('buyer-order-details.title'))

@push('scripts')
    @vite('resources/js/buyer-order-details.js')
@endpush

@section('content')
    <div id="buyer-order-details">
        <a class="text-link" href="{{ route('orders') }}">{{ __('buyer-order-details.all_orders') }}</a>
        <div class="panel panel-body" role="status">{{ __('buyer-order-details.loading') }}</div>
    </div>
    @include('dashboard.order-delivery')
    <script type="application/json" id="buyer-order-details-config">{!! \Illuminate\Support\Js::encode($config) !!}</script>
    <noscript><p>{{ __('buyer-orders.javascript_required') }}</p></noscript>
@endsection
