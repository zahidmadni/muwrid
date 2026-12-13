@extends('layouts.admin')
@section('title', __('fulfilment.packing'))
@push('styles')@include('admin.fulfilment._styles')@endpush
@section('content')
@php($zone = config('procurement.timezone'))
<div class="pickup-page pk-index grn-page ob-page">
    @include('admin.fulfilment._head', ['icon' => 'layers', 'title' => __('fulfilment.packing'), 'subtitle' => __('fulfilment.packing_sub'), 'count' => $records->total()])
    @include('admin.fulfilment._ready', ['orders' => $waiting, 'icon' => 'box', 'heading' => __('fulfilment.ready_to_pack'),
        'route' => 'admin.outbound.packing.create', 'method' => 'get', 'label' => __('fulfilment.pack')])
    <section class="panel pk-panel">
        @if($records->isEmpty())
            <div class="empty-state pk-empty"><span class="pk-empty-icon"><x-icon name="layers"/></span><h3>{{ __('fulfilment.empty_packing') }}</h3></div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['fulfilment.number', 'dashboard.order', 'fulfilment.cartons', 'fulfilment.weight', 'fulfilment.packed_by', 'fulfilment.packed_at'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                    @foreach($records as $record)
                        <tr class="pk-row">
                            <td data-label="{{ __('fulfilment.number') }}"><bdi>{{ $record->number }}</bdi>
                                @if($record->photo_path) · <a class="text-link" href="{{ route('admin.outbound.packing.photo', $record->id) }}" target="_blank" rel="noopener">{{ __('fulfilment.photo') }}</a>@endif</td>
                            <td data-label="{{ __('dashboard.order') }}"><a class="pk-chip" href="{{ route('admin.orders.show', $record->order_id) }}"><bdi>{{ $record->order?->number }}</bdi></a></td>
                            <td data-label="{{ __('fulfilment.cartons') }}">{{ $record->cartons }}</td>
                            <td data-label="{{ __('fulfilment.weight') }}">{{ $record->weight_kg !== null ? rtrim(rtrim((string) $record->weight_kg, '0'), '.').' kg' : '—' }}</td>
                            <td data-label="{{ __('fulfilment.packed_by') }}">{{ $record->packer?->name ?? '—' }}</td>
                            <td data-label="{{ __('fulfilment.packed_at') }}">{{ $record->packed_at?->timezone($zone)->translatedFormat('d M Y · H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($records->hasPages())<div class="pk-pager">{{ $records->links() }}</div>@endif
    </section>
</div>
@endsection
