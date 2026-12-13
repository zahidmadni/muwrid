@extends('layouts.admin')
@section('title', __('fulfilment.deliveries'))
@push('styles')@include('admin.fulfilment._styles')@endpush
@section('content')
@php($zone = config('procurement.timezone'))
<div class="pickup-page pk-index grn-page ob-page">
    @include('admin.fulfilment._head', ['icon' => 'truck', 'title' => __('fulfilment.deliveries'), 'subtitle' => __('fulfilment.deliveries_sub'), 'count' => $deliveries->total()])
    @include('admin.fulfilment._ready', ['orders' => $waiting, 'icon' => 'layers', 'heading' => __('fulfilment.ready_to_deliver'),
        'route' => 'admin.outbound.deliveries.create', 'method' => 'post', 'label' => __('fulfilment.create_delivery')])
    <section class="panel pk-panel">
        @if($deliveries->isEmpty())
            <div class="empty-state pk-empty"><span class="pk-empty-icon"><x-icon name="truck"/></span><h3>{{ __('fulfilment.empty_deliveries') }}</h3></div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['fulfilment.number', 'dashboard.order', 'dashboard.status', 'pickups.driver', 'fulfilment.delivered_at'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('receiving.open') }}</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach($deliveries as $delivery)
                        <tr class="pk-row">
                            <td data-label="{{ __('fulfilment.number') }}"><a class="pk-link" href="{{ route('pickups.show', $delivery->id) }}"><span class="pk-link-icon"><x-icon name="truck"/></span><bdi>{{ $delivery->number }}</bdi></a></td>
                            <td data-label="{{ __('dashboard.order') }}"><span class="pk-chip"><bdi>{{ $delivery->order?->number }}</bdi></span></td>
                            <td data-label="{{ __('dashboard.status') }}"><span class="pickup-state pk-state {{ $delivery->status }}">{{ __('pickups.'.$delivery->status) }}</span></td>
                            <td data-label="{{ __('pickups.driver') }}">{{ $delivery->shippingCompany?->name() ?? $delivery->courier?->name ?? '—' }}</td>
                            <td data-label="{{ __('fulfilment.delivered_at') }}">{{ $delivery->delivered_at?->timezone($zone)->translatedFormat('d M Y · H:i') ?? '—' }}</td>
                            <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($deliveries->hasPages())<div class="pk-pager">{{ $deliveries->links() }}</div>@endif
    </section>
</div>
@endsection
