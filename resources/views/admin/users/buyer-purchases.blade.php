<section class="buyer-surface buyer-purchases" id="buyer-products">
    <header class="buyer-surface-header">
        <h2>{{ __('buyers.purchased_products') }}</h2>
        <span class="buyer-symbol"><x-icon name="box" size="19"/></span>
    </header>
    @if($buyerPurchases === null)
        <div class="buyer-empty">
            <p>{{ __('buyers.no_completed_sales') }}</p>
        </div>
    @else
        @php
            ['sale' => $sale, 'saleItems' => $saleItems, 'mostPurchased' => $mostPurchased, 'products' => $products] = $buyerPurchases;
        @endphp
        <div class="buyer-purchases-grid">
            <section aria-labelledby="buyer-latest-sale">
                <div class="buyer-purchase-heading">
                    <div>
                        <h3 id="buyer-latest-sale">{{ __('buyers.latest_sale') }}</h3>
                        <p><bdi>{{ $sale->number }}</bdi> · {{ $sale->created_at->translatedFormat('d M Y') }}</p>
                    </div>
                    <x-riyal-amount :amount="$sale->total / 100" :decimals="2"/>
                </div>
                @if($saleItems->isNotEmpty())
                    <div class="buyer-product-grid">
                        @foreach($saleItems as $item)
                            @include('admin.users.buyer-product-card', ['item' => $item, 'product' => $products->get($item->product_id), 'showPrice' => true])
                        @endforeach
                    </div>
                @else
                    <p class="buyer-purchase-note">{{ __('buyers.no_sale_products') }}</p>
                @endif
                @can('admin.orders')
                    <a class="text-link buyer-sale-link" href="{{ route('admin.orders.show', $sale) }}">{{ __('buyers.view_sale_order') }}</a>
                @endcan
            </section>
            <section aria-labelledby="buyer-top-products">
                <div class="buyer-purchase-heading">
                    <div>
                        <h3 id="buyer-top-products">{{ __('buyers.most_purchased') }}</h3>
                        <p>{{ __('buyers.ranked_by_quantity') }}</p>
                    </div>
                </div>
                <div class="buyer-product-grid">
                    @forelse($mostPurchased as $item)
                        @include('admin.users.buyer-product-card', ['item' => $item, 'product' => $products->get($item->product_id), 'showPrice' => false])
                    @empty
                        <p class="buyer-purchase-note">{{ __('buyers.no_sale_products') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</section>
