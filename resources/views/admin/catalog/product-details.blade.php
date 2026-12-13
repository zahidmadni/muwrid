@extends('layouts.admin')

@section('title', $product->catalogText('name'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-catalog.css') }}?v={{ filemtime(public_path('css/admin-catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-marketplace-detail.css') }}?v={{ filemtime(public_path('css/admin-marketplace-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-marketplace-base.css') }}?v={{ filemtime(public_path('css/admin-marketplace-base.css')) }}">
@endpush

@section('content')
    <div class="buyer-marketplace bmp-detail" style="--bm-ink:#18382d;--bm-green:#176b53;--bm-muted:#566f63;--bm-line:#dfe9e3;--bm-soft:#edf6f0">
        <nav class="bmp-breadcrumb"><a href="{{ route('admin.products.index') }}">{{ __('catalog.products') }}</a><span class="bmp-breadcrumb-chevron" aria-hidden="true">›</span><span aria-current="page"><bdi>{{ $product->catalogText('name') }}</bdi></span></nav>
        <div class="bmp-hero">
            <div class="bmp-gallery"><div class="bmp-primary">
                @if($product->image_path)<img class="bmp-image-content" src="{{ \App\Services\UploadStorage::url($product->image_path) }}" alt="{{ $product->catalogText('name') }}">@else<x-product-art :type="$product->illustration"/>@endif
            </div></div>
            <section class="bmp-summary">
                <div class="bmp-heading"><div>
                    <p class="bmp-category">{{ $product->category ?: __('catalog.category_ids') }}</p>
                    <h1><bdi>{{ $product->catalogText('name') }}</bdi></h1>
                </div></div>
                <div class="bmp-meta"><bdi>{{ $product->brand?->catalogText('name') }}</bdi><bdi>{{ __('catalog.sku') }} · {{ $product->sku }}</bdi><span class="bm-stock {{ $product->active ? 'is-stock' : '' }}">{{ __($product->active ? 'catalog.active' : 'catalog.inactive') }}</span></div>
                <div class="bmp-price"><x-riyal-amount :amount="$product->price/100" :decimals="2"/></div>
                <dl class="bmp-highlights">
                    <div><span>◈</span><div><dt>{{ __('catalog.unit') }}</dt><dd><bdi>{{ $product->unit ?: '—' }}</bdi></dd></div></div>
                    <div><span>▦</span><div><dt>{{ __('catalog.stock') }}</dt><dd>@if($product->stock_quantity === null){{ __('catalog.unchosen') }}@else<x-localized-number :value="$product->stock_quantity"/>@endif</dd></div></div>
                </dl>
                @can('catalog.products.edit')<div class="bmp-actions"><a class="btn btn-primary" href="{{ route('admin.products.edit',$product) }}">{{ __('catalog.update.products') }}</a></div>@endcan
            </section>
        </div>
        <section class="bmp-info panel">
            <div class="bmp-tabs"><button type="button" aria-selected="true">{{ __('catalog.description') }}</button><button type="button">{{ __('catalog.category_ids') }}</button><button type="button">{{ __('catalog.brand_id') }}</button></div>
            <div class="bmp-panel"><div class="bmp-description-panel"><p class="bmp-description" dir="auto">{!! $product->catalogText('description') ? \App\Support\ProductDescription::html($product->catalogText('description')) : __('catalog.unchosen') !!}</p>
                <aside class="bmp-facts"><h2>{{ __('catalog.products') }}</h2><dl>@foreach($product->categories as $category)<div><span>◈</span><dt>{{ __('catalog.category_ids') }}</dt><dd><bdi>{{ $category->catalogText('name') }}</bdi></dd></div>@endforeach</dl></aside>
            </div></div>
        </section>
    </div>
@endsection
