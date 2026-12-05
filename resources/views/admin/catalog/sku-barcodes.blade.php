@extends('layouts.admin')
@section('title', __('catalog.print_sku_barcode'))

@push('scripts')
    @vite('resources/js/sku-barcodes.js')
@endpush

@section('content')
<div id="sku-barcode-workspace" aria-busy="true"><p class="panel-body">{{ __('sku-barcode.loading') }}</p></div>
<script id="sku-barcode-config" type="application/json">{!! \Illuminate\Support\Js::encode($config) !!}</script>
@endsection
