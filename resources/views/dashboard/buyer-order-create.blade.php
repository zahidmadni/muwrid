@extends('layouts.app')

@section('title', __('buyer-order-create.title'))

@push('scripts')
    @vite('resources/js/buyer-order-create.js')
@endpush

@section('content')
    <div id="buyer-order-create">
        <div class="panel panel-body" role="status">{{ __('buyer-order-create.loading') }}</div>
    </div>
    <script type="application/json" id="buyer-order-create-config">{!! \Illuminate\Support\Js::encode($config) !!}</script>
    <noscript><p>{{ __('buyer-orders.javascript_required') }}</p></noscript>
@endsection
