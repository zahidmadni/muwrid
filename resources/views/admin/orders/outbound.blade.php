{{-- Outbound progress for the order: picking → packing → delivery, with the printable documents. --}}
@php($outbound = app(\App\Services\OutboundFulfilment::class))
@php($picking = $outbound->activePicking($order))
@php($packing = $order->packing)
@php($delivery = $outbound->activeDelivery($order))
@php($open = in_array($order->status, \App\Services\OutboundFulfilment::OPEN, true))
@php($documents = in_array($order->status, ['approved', 'processing', 'shipped', 'delivered'], true))
@if($documents || $picking || $delivery)
<section class="pa-sourcing" aria-labelledby="outbound-title">
    <div class="pa-sourcing-head">
        <h2 id="outbound-title"><x-icon name="truck"/>{{ __('fulfilment.outbound') }}</h2>
        <p class="pa-muted">{{ __('fulfilment.order_hint') }}</p>
    </div>
    <article class="panel pa-panel">
        <dl class="pa-record-grid ob-order">
            <div><dt>{{ __('fulfilment.picking') }}</dt><dd>
                @if($picking)
                    @can('pick-orders')<a class="text-link" href="{{ route('admin.outbound.picking.show', $picking->id) }}"><bdi>{{ $picking->number }}</bdi></a>@else<bdi>{{ $picking->number }}</bdi>@endcan
                    · {{ __('fulfilment.status.'.$picking->status) }}
                @elseif($open && $outbound->ready($order))
                    @can('pick-orders')
                        <form method="post" action="{{ route('admin.outbound.picking.create', $order->id) }}">@csrf<button class="btn btn-primary">{{ __('fulfilment.create_picking') }}</button></form>
                    @else {{ __('fulfilment.ready_to_pick') }} @endcan
                @else
                    {{ $open ? __('fulfilment.waiting_stock') : '—' }}
                @endif
            </dd></div>
            <div><dt>{{ __('fulfilment.packing') }}</dt><dd>
                @if($packing)
                    <bdi>{{ $packing->number }}</bdi> · {{ trans_choice('fulfilment.carton_count', $packing->cartons) }}
                @elseif($open && $picking?->status === 'completed')
                    @can('pick-orders')<a class="btn btn-primary" href="{{ route('admin.outbound.packing.create', $order->id) }}">{{ __('fulfilment.pack') }}</a>@else {{ __('fulfilment.ready_to_pack') }} @endcan
                @else — @endif
            </dd></div>
            <div><dt>{{ __('fulfilment.delivery') }}</dt><dd>
                @if($delivery)
                    @can('manage-deliveries')<a class="text-link" href="{{ route('pickups.show', $delivery->id) }}"><bdi>{{ $delivery->number }}</bdi></a>@else<bdi>{{ $delivery->number }}</bdi>@endcan
                    · {{ __('pickups.'.$delivery->status) }}
                @elseif($packing && $order->status === 'processing')
                    @can('manage-deliveries')
                        <form method="post" action="{{ route('admin.outbound.deliveries.create', $order->id) }}">@csrf<button class="btn btn-primary">{{ __('fulfilment.create_delivery') }}</button></form>
                    @else {{ __('fulfilment.ready_to_deliver') }} @endcan
                @else — @endif
            </dd></div>
            @if($documents)
            <div><dt>{{ __('fulfilment.documents') }}</dt><dd>
                <a class="text-link" target="_blank" rel="noopener" href="{{ route('admin.outbound.proforma', $order->id) }}">{{ __('fulfilment.doc.proforma') }}</a>
                @if($packing) · <a class="text-link" target="_blank" rel="noopener" href="{{ route('admin.outbound.delivery-note', $order->id) }}">{{ __('fulfilment.doc.delivery_note') }}</a>@endif
            </dd></div>
            @endif
        </dl>
    </article>
</section>
@endif
