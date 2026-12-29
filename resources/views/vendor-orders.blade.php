@extends('layouts.app')
@section('title', __('vendors.order_menu.'.$queue))
@push('styles')
    @vite('resources/js/admin-orders.js')
    <style>
        .ow .ow-heading-copy { flex-wrap:nowrap; align-items:flex-start }
        .ow .ow-heading-copy > svg { margin-block-start:3px }
        .ow .vendor-order-dialog { position:fixed; inset:0; margin:0; margin-inline-start:auto; width:min(460px,100%); max-width:100%; height:100dvh; max-height:100dvh; border:0; padding:0; color:var(--ow-ink); }
        .vendor-order-dialog::backdrop { background:rgb(16 36 28 / 35%); }
        .ow .ow-metric[aria-current] { border-color:var(--ow-green) }
        .ow .ow-row-actions .btn { min-height:30px; padding:4px 8px; font-size:11px }
        .ow .ow-row-actions { flex-wrap:nowrap; white-space:nowrap }
        .ow .ow-ready_for_pickup { background:#dff3e4; color:#155d36 }
        .ow .ow-change_requested { background:#fff1d7; color:#885000 }
        @media (min-width:1200px) { .ow .vendor-summary { grid-template-columns:repeat(auto-fit,minmax(125px,1fr)) } }
    </style>
@endpush
@section('content')
<section class="ow ow-compact">
    <header class="ow-heading">
        <div class="ow-heading-copy">
            <x-icon name="box"/>
            <div><h2>{{ __('vendors.order_menu.'.$queue) }}</h2><p>{{ __('vendors.orders_intro') }}</p></div>
        </div>
        <div class="ow-tools">
            <a class="ow-btn ow-export" href="{{ request()->fullUrlWithQuery(['export'=>'csv','page'=>null]) }}"><x-icon name="download"/>{{ __('order-workspace.export') }}</a>
            <a class="ow-btn ow-primary" href="{{ request()->fullUrl() }}"><x-icon name="refresh"/>{{ __('order-workspace.refresh') }}</a>
        </div>
    </header>
    <div class="ow-summary vendor-summary">
        @php
            $icons = ['pending'=>'clock', 'approved'=>'check', 'processing'=>'box', 'delivered'=>'truck', 'rejected'=>'return', 'cancelled'=>'return', 'change_requested'=>'pencil', 'ready_for_pickup'=>'check'];
            $cards = $queue === 'all' ? ['pending', 'approved', 'delivered', 'rejected'] : (count($statuses) > 1 ? array_keys($statuses) : []);
        @endphp
        @foreach(['total'=>'box'] + array_intersect_key($icons, array_flip($cards)) as $key => $icon)
            @php($status = $key === 'total' ? null : $key)
            <a class="ow-metric ow-metric-{{ $key }}" href="{{ request()->fullUrlWithQuery(['status' => $status, 'page' => null]) }}" @if(request('status') === $status) aria-current="true" @endif>
                <x-icon :name="$icon"/>
                <span><span>{{ $status ? $statuses[$status] : __('order-workspace.total_orders') }}</span>
                <strong>{{ $status ? ($summary->get($status)?->quantity ?? 0) : $summary->sum('quantity') }}</strong></span>
            </a>
        @endforeach
        <article class="ow-metric ow-value">
            <x-icon name="wallet"/>
            <div><span>{{ __('order-workspace.total_value') }}</span><x-riyal-amount class="ow-money" :amount="$value/100" :decimals="2"/></div>
        </article>
    </div>
    <form class="ow-filter-row" action="{{ url()->current() }}" method="get">
        @foreach(['queue','sort','direction'] as $field)
            @if(request()->filled($field))<input type="hidden" name="{{ $field }}" value="{{ request($field) }}">@endif
        @endforeach
        <label class="ow-search"><x-icon name="search"/><input type="search" name="q" value="{{ request('q') }}" maxlength="160" placeholder="{{ __('vendors.orders_search') }}" aria-label="{{ __('vendors.orders_search') }}"></label>
        @if(count($statuses) > 1)
        <select name="status" aria-label="{{ __('order-workspace.status') }}">
            <option value="">{{ __('order-workspace.all_statuses') }}</option>
            @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @endif
        <div class="ow-filter-pair">
            <input type="date" name="from" value="{{ request('from') }}" aria-label="{{ __('order-workspace.date_from') }}">
            <input type="date" name="to" value="{{ request('to') }}" aria-label="{{ __('order-workspace.date_to') }}">
        </div>
        <select name="per_page" aria-label="{{ __('order-workspace.per_page') }}">
            @foreach([10,25,50] as $size)
                <option value="{{ $size }}" @selected($orders->perPage() === $size)>{{ __('order-workspace.per_page') }} · {{ $size }}</option>
            @endforeach
        </select>
        <button class="ow-btn ow-primary">{{ __('order-workspace.apply') }}</button>
        <a class="ow-btn" href="{{ route('orders', request()->only('queue')) }}">{{ __('order-workspace.clear') }}</a>
    </form>
    <div class="ow-filter-meta">{{ __('vendors.order_menu.'.$queue) }} ({{ $orders->total() }})@if($uncosted) · {{ trans_choice('vendors.uncosted_orders', $uncosted) }}@endif</div>
    <div class="ow-table-wrap" role="region" aria-label="{{ __('order-workspace.all_orders') }}" tabindex="0">
        <table class="ow-table">
            <thead><tr>
                @foreach(['order','items','total','status','date','actions'] as $column)
                    @php($sorted = request('sort','date') === $column)
                    @php($ascending = request('direction','desc') === 'asc')
                    <th scope="col" @if($sorted) aria-sort="{{ $ascending ? 'ascending' : 'descending' }}" @endif>
                        @if(in_array($column,['order','total','status','date']))
                            <a href="{{ request()->fullUrlWithQuery(['sort'=>$column,'direction'=>$sorted && $ascending ? 'desc' : 'asc','page'=>null]) }}">
                                {{ __('order-workspace.'.$column) }} <span aria-hidden="true">{{ $sorted ? ($ascending ? '↑' : '↓') : '↕' }}</span>
                            </a>
                        @else
                            {{ __('order-workspace.'.$column) }}
                        @endif
                    </th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($orders as $order)
                    @php($task = $order->procurements->first())
                    <tr>
                        <td data-column="order"><a class="ow-text ow-number" href="{{ route('orders.show', $order) }}"><bdi>{{ $order->number }}</bdi></a></td>
                        <td>{{ $order->items->count() }}</td>
                        <td>@if($order->vendor_amount === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount class="ow-money" :amount="$order->vendor_amount/100" :decimals="2"/>@endif</td>
                        <td><span class="ow-status ow-{{ $order->status }}">{{ $statuses[$order->status] ?? $order->status }}</span></td>
                        <td data-column="date"><time class="ow-date" datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->translatedFormat('d M Y') }}<small>{{ $order->created_at->format('H:i') }}</small></time></td>
                        <td><div class="ow-row-actions">
                            <button type="button" class="ow-icon-button" aria-label="{{ __('order-workspace.details') }} {{ $order->number }}" title="{{ __('order-workspace.details') }}" aria-haspopup="dialog" aria-controls="order-{{ $order->id }}"><x-icon name="eye"/></button>
                            <a class="ow-icon-button" href="{{ route('orders.show', $order) }}" aria-label="{{ __('order-workspace.full_order') }} {{ $order->number }}" title="{{ __('order-workspace.full_order') }}"><x-icon name="file"/></a>
                            @if($task && !$task->closed_at)
                                @include('procurement-response')
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ in_array($queue, ['changes', 'ready'], true) && $summary->isEmpty() && !request()->anyFilled(['q', 'from', 'to']) ? __('vendors.empty_'.$queue) : __('order-workspace.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
    @foreach($orders as $order)
        <dialog class="vendor-order-dialog" id="order-{{ $order->id }}" aria-labelledby="title-{{ $order->id }}">
            <div class="ow-drawer">
                <header class="ow-drawer-header">
                    <h3 id="title-{{ $order->id }}">{{ __('order-workspace.details') }}</h3>
                    <a class="ow-text" href="{{ route('orders.show', $order) }}">{{ __('order-workspace.full_order') }}</a>
                    <form method="dialog"><button class="ow-icon-button" aria-label="{{ __('order-workspace.close') }}"><x-icon name="close"/></button></form>
                </header>
                <div class="ow-drawer-body">
                    <div class="ow-order-hero">
                        <div><strong><bdi>{{ $order->number }}</bdi></strong><small>{{ $order->created_at->translatedFormat('d M Y · H:i') }}</small></div>
                        <div>@if($order->vendor_amount === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount class="ow-money" :amount="$order->vendor_amount/100" :decimals="2"/>@endif<span class="ow-status ow-{{ $order->status }}">{{ $statuses[$order->status] ?? $order->status }}</span></div>
                    </div>
                    <section class="ow-drawer-section">
                        <h4>{{ __('order-workspace.items') }} ({{ $order->items->count() }})</h4>
                        <ul class="ow-items">
                            @foreach($order->items as $item)
                                <li>
                                    <div class="ow-item-image"><x-icon name="box"/></div>
                                    <div><strong>{{ $item->name }}</strong><small><bdi>{{ $item->product->sku }}</bdi> × {{ $item->requestedQuantity() }}</small></div>
                                    @if($item->vendorCostTotal() === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount class="ow-money" :amount="$item->vendorCostTotal()/100" :decimals="2"/>@endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    @if($task = $order->procurements->first())
                        <section class="ow-drawer-section">@include('procurement-response')</section>
                    @endif
                </div>
            </div>
        </dialog>
    @endforeach
</section>
<script>
document.querySelectorAll('.ow-table button[aria-haspopup="dialog"]').forEach(button => {
    button.addEventListener('click', () => document.getElementById(button.getAttribute('aria-controls')).showModal());
});
</script>
@endsection
