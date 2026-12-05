@extends('layouts.admin')
@section('title', __('dashboard.'.$section))
@section('content')
<div class="page-heading">
    <h2>{{ __('dashboard.'.$section) }}</h2>
</div>
@if(isset($products) && $products->isNotEmpty())
    <section class="panel table-wrap">
        <table>
            <thead>
                <tr><th>{{ __('dashboard.product') }}</th><th>SKU</th><th>{{ __('catalog.stock_quantity') }}</th></tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td><a class="text-link" href="{{ route('admin.products.show', $product) }}">{{ $product->name }}</a></td>
                        <td><bdi>{{ $product->sku }}</bdi></td>
                        <td>{{ $product->stock_quantity ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
    {{ $products->links() }}
@else
    <section class="panel"><div class="empty-state"><p>{{ __('dashboard.inventory_empty') }}</p></div></section>
@endif
@endsection
