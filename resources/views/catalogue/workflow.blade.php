@extends($layout, ['accountArea' => $accountArea, 'vendorRole' => $vendorRole])
@php($title = $workflow['editor'] !== null
    ? __('product-workflow.'.(isset($workflow['editor']['id']) ? 'edit' : 'create'))
    : __('product-workflow.'.($workflow['mode'] === 'products' ? ($workflow['vendor'] ? 'my_products' : 'management') : $workflow['mode'])))
@section('title', $title)

@push('scripts')
    @vite('resources/js/product-catalogue.js')
@endpush

@section('content')
<x-success-toast template />
<div id="product-catalogue"><p class="panel-body" role="status">{{ __('product-workflow.loading') }}</p><noscript>{{ __('catalog.javascript_required') }}</noscript></div>
<script id="product-catalogue-config" type="application/json">{!! \Illuminate\Support\Js::encode($workflow) !!}</script>
@endsection
