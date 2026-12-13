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
                <tr><th>{{ __('dashboard.product') }}</th><th>SKU</th><th>{{ __('receiving.stock.warehouse') }}</th><th>{{ __('receiving.stock.reserved') }}</th><th>{{ __('receiving.stock.available') }}</th><th>{{ __('receiving.blocked_quantity') }}</th><th>{{ __('receiving.stock.vendor') }}</th></tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td><a class="text-link" href="{{ route('admin.products.show', $product) }}">{{ $product->name }}</a></td>
                        <td><bdi>{{ $product->sku }}</bdi></td>
                        <td><strong>{{ (int) $product->warehouse_quantity }}</strong></td>
                        <td>{{ (int) $product->reserved_quantity }}</td>
                        <td>{{ max(0, (int) $product->warehouse_quantity - (int) $product->reserved_quantity) }}</td>
                        <td>@if($product->blocked_quantity)<span class="text-danger">{{ $product->blocked_quantity }}</span>@else 0 @endif</td>
                        <td class="muted" title="{{ __('receiving.stock.vendor_hint') }}">{{ $product->stock_quantity ?? '—' }}</td>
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
