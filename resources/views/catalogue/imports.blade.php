@extends($layout, ['accountArea' => $accountArea, 'vendorRole' => $vendorRole])
@section('title', $title)

@push('scripts')
    @vite('resources/js/product-catalogue.js')
@endpush

@section('content')
<div class="page-heading"><h2>{{ $title }}</h2></div>
<div id="product-catalogue-import"><noscript>{{ __('catalog.javascript_required') }}</noscript></div>
<script id="product-catalogue-config" type="application/json">{!! \Illuminate\Support\Js::encode($workflow) !!}</script>
@endsection
