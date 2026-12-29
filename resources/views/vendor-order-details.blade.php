@extends('layouts.app')
@section('title', $order['number'].' · '.__('buyer-order-details.title'))
@push('styles')
    @include('pickups.styles')
    <link rel="stylesheet" href="{{ asset('css/procurement-actions.css') }}?v={{ filemtime(public_path('css/procurement-actions.css')) }}">
    @vite('resources/js/admin-order-details.js')
    <style>
        .vendor-detail .bod-totals { inline-size:100%; margin:0 }
        .vendor-detail .bod-fields { font-size:12px }
        .vendor-detail .bod-fields time { white-space:nowrap }
        .vendor-detail .bod-progress { overflow-x:auto }
        .vendor-detail .bod-progress ol { min-inline-size:min(100%,480px) }
        @media print {
            .sidebar,.topbar,.bod-back,.bod-actions,.app-footer,.vendor-detail form {display:none!important}
            body .app-shell {margin:0!important}
        }
    </style>
@endpush
@section('content')
<article class="buyer-order-detail admin-order-detail vendor-detail">
    <div class="bod-back">
        <a class="text-link" href="{{ route('orders') }}"><span aria-hidden="true">←</span> {{ __('buyer-order-details.all_orders') }}</a>
    </div>
    <header class="bod-heading">
        <div class="bod-heading-copy">
            <div class="bod-title">
                <h1><bdi>{{ $order['number'] }}</bdi></h1>
                @if($canPrepare && $pickups->isNotEmpty())
                    <span class="pickup-state">{{ __('pickups.partial') }}</span>
                @endif
                <span class="bod-status status-{{ $order['status'] }}">{{ $statuses[$order['status']] ?? $order['status'] }}</span>
            </div>
            <ul class="bod-meta">
                <li><x-icon name="calendar"/>{{ $order['created_at']->translatedFormat('d M Y · H:i') }}</li>
                <li><x-icon name="box"/>{{ trans_choice('buyer-order-details.product_count', $items->count()) }}</li>
            </ul>
        </div>
        <div class="bod-actions">
            @if($canPrepare)
                <a class="btn btn-primary" href="#prepare-pickup">{{ __('vendors.order_menu.ready') }}</a>
            @endif
            @if($task && \App\Services\ProcurementActions::vendorCanAct($task))
                <a class="btn btn-light" href="#respond"><x-icon name="message"/>{{ __('procurement-actions.respond') }}</a>
            @endif
            <button type="button" class="btn btn-light" onclick="window.print()"><x-icon name="file"/>{{ __('buyer-order-details.print') }}</button>
            @if($task && !$task->closed_at)
                @include('procurement-response')
            @endif
        </div>
    </header>
    <div class="bod-layout">
        <div class="bod-primary">
            <section class="panel bod-panel bod-progress aod-progress">
                <header><h2><x-icon name="clock"/>{{ __('buyer-order-details.progress') }}</h2></header>
                <ol style="--stage-count:{{ $history->count() }}">
                    @foreach($history as $event)
                        <li class="stage-{{ $event['state'] }} stage-{{ $event['status'] }}" @if($event['state'] === 'current') aria-current="step" @endif>
                            @php($icon = match ($event['status']) {
                                'cancelled', 'rejected' => 'close',
                                'processing' => 'box',
                                'shipped' => 'truck',
                                'placed', 'on_hold' => 'clock',
                                default => 'check',
                            })
                            <span class="bod-stage-icon"><x-icon :name="$event['state'] === 'completed' ? 'check' : $icon"/></span>
                            <strong>{{ $event['status'] === 'placed' ? __('buyer-order-details.placed') : $statuses[$event['status']] }}</strong>
                            @if($event['at'])
                                <time datetime="{{ $event['at'] }}">{{ Illuminate\Support\Carbon::parse($event['at'])->translatedFormat('d M · H:i') }}</time>
                            @elseif($event['state'] === 'skipped')
                                <small>{{ __('order-workspace.timeline_states.skipped') }}</small>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
            <section class="panel bod-panel bod-items">
                <header><h2><x-icon name="box"/>{{ __('buyer-order-details.items') }} ({{ $items->count() }})</h2></header>
                <div class="bod-table-wrap">
                    <table class="bod-table">
                        <thead><tr>
                            @foreach(['buyer-order-details.product','buyer-order-details.sku','buyer-order-details.qty','procurement-actions.your_cost','buyer-order-details.line_total'] as $key)
                                <th scope="col">{{ __($key) }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td><div class="bod-product">
                                    <span class="bod-product-image">
                                        @if($image = $item->product?->catalogueThumbnailUrl())
                                            <img src="{{ $image }}" alt="" loading="lazy">
                                        @else
                                            <x-icon name="box"/>
                                        @endif
                                    </span>
                                    <bdi>{{ $item->name }}</bdi>
                                </div></td>
                                <td><span class="bod-mobile-label">{{ __('buyer-order-details.sku') }}</span><bdi class="bod-sku">{{ $item->product?->sku }}</bdi></td>
                                <td><span class="bod-mobile-label">{{ __('buyer-order-details.qty') }}</span><span class="bod-quantity">{{ $item->requestedQuantity() }}</span></td>
                                <td><span class="bod-mobile-label">{{ __('procurement-actions.your_cost') }}</span>@if($item->vendor_cost === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount :amount="$item->vendor_cost/100" :decimals="2"/>@endif</td>
                                <td><span class="bod-mobile-label">{{ __('buyer-order-details.line_total') }}</span>@if($item->vendorCostTotal() === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount :amount="$item->vendorCostTotal()/100" :decimals="2"/>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            @if($task)
                @include('procurement-actions')
            @endif
            @if($canPrepare)
                @include('pickups.prepare')
            @endif
        </div>
        <aside class="bod-sidebar">
            @if($pickups->isNotEmpty())
                <section class="panel bod-panel">
                    <header><h2><x-icon name="truck"/>{{ __('pickups.title') }}</h2></header>
                    @foreach($pickups as $pickup)
                        <a class="pickup-reference" href="{{ route('pickups.show',$pickup) }}"><bdi>{{ $pickup->number }}</bdi> · {{ __('pickups.'.$pickup->status) }}</a>
                    @endforeach
                </section>
            @endif
            <section class="panel bod-panel">
                <header><h2><x-icon name="wallet"/>{{ __('buyer-order-details.summary') }}</h2></header>
                <dl class="bod-totals">
                    <div class="bod-grand-total"><dt>{{ __('vendors.before_tax') }}</dt><dd>@if($total === null)<span class="muted">{{ __('procurement-actions.not_set') }}</span>@else<x-riyal-amount :amount="$total/100" :decimals="2"/>@endif</dd></div>
                </dl>
            </section>
            @if($task)
                <section class="panel bod-panel">
                    <header><h2><x-icon name="bell"/>{{ __('inbox.history') }}</h2></header>
                    <dl class="bod-fields">
                        @foreach($task->notices as $notice)
                            <div><dt>{{ $notice->sequence ? __('procurement.reminder',['count'=>$notice->sequence]) : __('procurement.new') }}</dt>
                            <dd><time>{{ $notice->created_at->translatedFormat('d M · H:i') }}</time></dd></div>
                        @endforeach
                        @if($task->closed_at)
                            <div><dt>{{ __('procurement.'.$task->reason) }}</dt><dd>{{ $task->closed_at->translatedFormat('d M · H:i') }}</dd></div>
                        @endif
                    </dl>
                </section>
            @endif
        </aside>
    </div>
</article>
@endsection
