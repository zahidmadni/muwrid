@extends('layouts.admin')

@section('title', $product->catalogText('name'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-catalog.css') }}?v={{ filemtime(public_path('css/admin-catalog.css')) }}">
@endpush

@section('content')
    <div class="page-heading">
        <div>
            <a class="text-link" href="{{ route('admin.products.index') }}">{{ __('catalog.products') }}</a>
            <h2><bdi>{{ $product->catalogText('name') }}</bdi></h2>
        </div>
        @can('catalog.products.edit')
            <a class="btn btn-primary" href="{{ route('admin.products.edit', $product) }}">{{ __('catalog.update.products') }}</a>
        @endcan
    </div>
    <article class="panel catalog-product-detail">
        <div class="catalog-product-detail-image">
            @if($product->image_path)
                <img src="{{ \App\Services\UploadStorage::url($product->image_path) }}" alt="">
            @else
                <x-product-art :type="$product->illustration" />
            @endif
        </div>
        <div class="catalog-product-detail-body">
            <span class="catalog-badge" data-inactive="{{ $product->active ? 'false' : 'true' }}">
                {{ __($product->active ? 'catalog.active' : 'catalog.inactive') }}
            </span>
            <dl>
                <div><dt>{{ __('catalog.sku') }}</dt><dd><bdi>{{ $product->sku }}</bdi></dd></div>
                <div><dt>{{ __('catalog.brand_id') }}</dt><dd><bdi>{{ $product->brand?->catalogText('name') ?? __('catalog.unchosen') }}</bdi></dd></div>
                <div>
                    <dt>{{ __('catalog.category_ids') }}</dt>
                    <dd class="catalog-category-tags">
                        @forelse($product->categories as $category)
                            <span><bdi>{{ $category->catalogText('name') }}</bdi></span>
                        @empty
                            <bdi>{{ $product->category ?: __('catalog.unchosen') }}</bdi>
                        @endforelse
                    </dd>
                </div>
                <div><dt>{{ __('catalog.price') }}</dt><dd><x-riyal-amount :amount="$product->price / 100" :decimals="2"/></dd></div>
                <div><dt>{{ __('catalog.unit') }}</dt><dd><bdi>{{ $product->unit }}</bdi></dd></div>
                <div>
                    <dt>{{ __('catalog.stock') }}</dt>
                    <dd>@if($product->stock_quantity === null){{ __('catalog.unchosen') }}@else<x-localized-number :value="$product->stock_quantity" />@endif</dd>
                </div>
            </dl>
            @if($description = $product->catalogText('description'))
                <div class="catalog-product-detail-description">
                    <h2>{{ __('catalog.description') }}</h2>
                    <p dir="auto">{!! \App\Support\ProductDescription::html($description) !!}</p>
                </div>
            @endif
        </div>
    </article>
@endsection
