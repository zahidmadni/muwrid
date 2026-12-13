{{-- How each line of the master order is sourced: MUWRID warehouse stock first, the rest from the vendor. --}}
@php($split = $order->items->filter(fn ($item) => $item->warehouse_quantity > 0))
@if($split->isNotEmpty())
<section class="pa-sourcing" aria-labelledby="split-title">
    <div class="pa-sourcing-head">
        <h2 id="split-title"><x-icon name="layers"/>{{ __('procurement-actions.split.title') }}</h2>
        <p class="pa-muted">{{ __('procurement-actions.split.hint') }}</p>
    </div>
    <article class="panel pa-panel">
        <div class="table-wrap"><table class="pa-record-lines">
            <thead><tr><th>{{ __('procurement-actions.record.product') }}</th><th>{{ __('procurement-actions.split.ordered') }}</th>
                <th>{{ __('procurement-actions.split.source') }}</th></tr></thead>
            <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td><span class="pa-chip"><x-icon name="box"/>{{ __('procurement-actions.split.warehouse', ['count' => (int) $item->warehouse_quantity]) }}</span>
                        <span class="pa-chip"><x-icon name="building"/>{{ __('procurement-actions.split.vendor', ['count' => $item->requestedQuantity()]) }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </article>
</section>
@endif
