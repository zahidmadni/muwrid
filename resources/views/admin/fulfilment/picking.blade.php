@extends('layouts.admin')
@section('title', __('fulfilment.picking'))
@push('styles')@include('admin.fulfilment._styles')@endpush
@section('content')
@php($zone = config('procurement.timezone'))
<div class="pickup-page pk-index grn-page ob-page">
    @include('admin.fulfilment._head', ['icon' => 'box', 'title' => __('fulfilment.picking'), 'subtitle' => __('fulfilment.picking_sub'), 'count' => $tasks->total()])
    @include('admin.fulfilment._ready', ['orders' => $ready, 'icon' => 'check', 'heading' => __('fulfilment.ready_to_pick'),
        'route' => 'admin.outbound.picking.create', 'method' => 'post', 'label' => __('fulfilment.create_picking')])
    <form class="grn-filters" method="get" action="{{ route('admin.outbound.picking') }}">
        <label>{{ __('dashboard.status') }}
            <select name="status">
                <option value="">{{ __('receiving.all') }}</option>
                @foreach(\App\Models\PickingTask::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('fulfilment.status.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-light">{{ __('receiving.filter') }}</button>
    </form>
    <section class="panel pk-panel">
        @if($tasks->isEmpty())
            <div class="empty-state pk-empty"><span class="pk-empty-icon"><x-icon name="box"/></span><h3>{{ __('fulfilment.empty_picking') }}</h3></div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['fulfilment.number', 'dashboard.order', 'dashboard.status', 'fulfilment.progress', 'receiving.date'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('receiving.open') }}</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach($tasks as $task)
                        <tr class="pk-row">
                            <td data-label="{{ __('fulfilment.number') }}"><a class="pk-link" href="{{ route('admin.outbound.picking.show', $task->id) }}"><span class="pk-link-icon"><x-icon name="box"/></span><bdi>{{ $task->number }}</bdi></a></td>
                            <td data-label="{{ __('dashboard.order') }}"><span class="pk-chip"><bdi>{{ $task->order?->number }}</bdi></span></td>
                            <td data-label="{{ __('dashboard.status') }}"><span class="pickup-state pk-state ob-{{ $task->status }}">{{ __('fulfilment.status.'.$task->status) }}</span></td>
                            <td data-label="{{ __('fulfilment.progress') }}"><bdi>{{ (int) $task->lines_sum_picked }} / {{ (int) $task->lines_sum_quantity }}</bdi></td>
                            <td data-label="{{ __('receiving.date') }}">{{ $task->created_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</td>
                            <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($tasks->hasPages())<div class="pk-pager">{{ $tasks->links() }}</div>@endif
    </section>
</div>
@endsection
