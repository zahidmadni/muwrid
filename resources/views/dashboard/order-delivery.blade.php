{{-- Buyer view of the order's delivery: status, carrier tracking, proof-of-delivery time, and the proforma invoice. --}}
@php($zone = config('procurement.timezone'))
@php($delivery = $order->deliveries()->where('status', '!=', 'cancelled')->with('shippingCompany')->latest('id')->first())
@php($proforma = in_array($order->status, ['approved', 'processing', 'shipped', 'delivered'], true))
@if($delivery || $proforma)
<section class="panel ob-buyer" aria-labelledby="ob-buyer-title">
    <h2 id="ob-buyer-title"><x-icon name="truck"/>{{ __('fulfilment.buyer.title') }}</h2>
    <dl>
        @if($delivery)
            <div><dt>{{ __('dashboard.status') }}</dt><dd>{{ __('fulfilment.buyer.status.'.(in_array($delivery->status, ['picked_up', 'delivered'], true) ? $delivery->status : 'preparing')) }}</dd></div>
            @if($delivery->shippingCompany)
                <div><dt>{{ __('pickups.carrier') }}</dt><dd>{{ $delivery->shippingCompany->name() }}
                    @if($link = $delivery->trackingLink()) · <a class="text-link" target="_blank" rel="noopener noreferrer" href="{{ $link }}">{{ __('fulfilment.buyer.track') }} <bdi>{{ $delivery->tracking_number }}</bdi></a>
                    @elseif($delivery->tracking_number) · <bdi>{{ $delivery->tracking_number }}</bdi>@endif
                </dd></div>
            @endif
            @if($delivery->picked_up_at)<div><dt>{{ __('fulfilment.buyer.shipped_at') }}</dt><dd>{{ $delivery->picked_up_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</dd></div>@endif
            @if($delivery->delivered_at)
                <div><dt>{{ __('fulfilment.buyer.delivered_at') }}</dt><dd>{{ $delivery->delivered_at->timezone($zone)->translatedFormat('d M Y · H:i') }}@if($delivery->receiver_name) · {{ __('fulfilment.received_by', ['name' => $delivery->receiver_name]) }}@endif</dd></div>
            @endif
        @endif
        @if($proforma)
            <div><dt>{{ __('fulfilment.documents') }}</dt><dd><a class="text-link" target="_blank" rel="noopener" href="{{ route('orders.proforma', $order) }}">{{ __('fulfilment.doc.proforma') }}</a></dd></div>
        @endif
    </dl>
</section>
@endif
