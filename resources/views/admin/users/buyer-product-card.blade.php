<article class="buyer-product-card">
    <div class="buyer-product-art">
        @if($product?->image_path)
            <img src="{{ \App\Services\UploadStorage::url($product->image_path) }}" alt="" loading="lazy" decoding="async">
        @elseif($product)
            <x-product-art :type="$product->illustration"/>
        @else
            <x-icon name="box" size="26"/>
        @endif
    </div>
    <div class="buyer-product-info">
        <h4><bdi>{{ $product?->catalogText('name') ?? $item->name }}</bdi></h4>
        <div class="buyer-product-meta">
            <span>{{ __('buyers.units_purchased', ['count' => number_format($item->quantity)]) }}</span>
            @if($showPrice)
                <x-riyal-amount :amount="$item->price / 100" :decimals="2"/>
            @endif
        </div>
    </div>
</article>
