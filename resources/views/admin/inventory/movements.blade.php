@extends('layouts.admin')
@section('title', __('dashboard.stock_movement'))
@push('styles')
    @include('pickups.styles')
    <link rel="stylesheet" href="{{ asset('css/receiving.css') }}?v={{ filemtime(public_path('css/receiving.css')) }}">
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
<div class="pickup-page pk-index grn-page">
    <header class="pk-hero">
        <span class="pk-hero-icon"><x-icon name="transfer"/></span>
        <div class="pk-hero-copy">
            <h1>{{ __('dashboard.stock_movement') }} <span class="pk-count">{{ $movements->total() }}</span></h1>
        </div>
    </header>
    <form class="grn-filters" method="get" action="{{ route('admin.inventory.stock-movement') }}" role="search">
        <label>{{ __('receiving.movement.search') }}
            <input type="search" name="q" maxlength="80" value="{{ $filters['q'] ?? '' }}">
        </label>
        <label>{{ __('receiving.movement.bucket') }}
            <select name="bucket">
                <option value="">{{ __('receiving.all') }}</option>
                @foreach(['saleable', 'blocked'] as $bucket)
                    <option value="{{ $bucket }}" @selected(($filters['bucket'] ?? null) === $bucket)>{{ __('receiving.movement.buckets.'.$bucket) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-light">{{ __('receiving.filter') }}</button>
    </form>
    <section class="panel pk-panel">
        @if($movements->isEmpty())
            <div class="empty-state pk-empty">
                <span class="pk-empty-icon"><x-icon name="transfer"/></span>
                <h3>{{ __('receiving.movement.empty') }}</h3>
            </div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['receiving.date', 'buyer-order-details.product', 'buyer-order-details.sku', 'receiving.location', 'receiving.movement.bucket', 'receiving.movement.quantity', 'receiving.movement.type', 'receiving.movement.reference', 'receiving.movement.user'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                    @foreach($movements as $movement)
                        <tr class="pk-row">
                            <td data-label="{{ __('receiving.date') }}">{{ $movement->created_at?->timezone($zone)->translatedFormat('d M Y · H:i') }}</td>
                            <td data-label="{{ __('buyer-order-details.product') }}">{{ $movement->product?->name ?? '—' }}</td>
                            <td data-label="{{ __('buyer-order-details.sku') }}"><bdi>{{ $movement->product?->sku ?? '—' }}</bdi></td>
                            <td data-label="{{ __('receiving.location') }}"><bdi>{{ $movement->location ? trim(($movement->location->warehouse?->code ? $movement->location->warehouse->code.' / ' : '').$movement->location->code) : '—' }}</bdi></td>
                            <td data-label="{{ __('receiving.movement.bucket') }}"><span @class(['pickup-state', 'grn-completed' => $movement->bucket === 'saleable', 'exception' => $movement->bucket === 'blocked'])>{{ __('receiving.movement.buckets.'.$movement->bucket) }}</span></td>
                            <td data-label="{{ __('receiving.movement.quantity') }}"><strong @class(['grn-qty', 'is-out' => $movement->quantity < 0])><bdi>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</bdi></strong></td>
                            <td data-label="{{ __('receiving.movement.type') }}">{{ __('receiving.movement.types.'.$movement->type) }}</td>
                            <td data-label="{{ __('receiving.movement.reference') }}">
                                @if($movement->reference instanceof \App\Models\ReceivingNote)
                                    <a class="text-link" href="{{ route('admin.inbound.receiving-notes.show', $movement->reference->id) }}"><bdi>{{ $movement->reference->number }}</bdi></a>
                                @elseif($movement->reference instanceof \App\Models\VendorReturn)
                                    <a class="text-link" href="{{ route('admin.returns.show', $movement->reference->id) }}"><bdi>{{ $movement->reference->number }}</bdi></a>
                                @else
                                    {{ $movement->note ?? '—' }}
                                @endif
                            </td>
                            <td data-label="{{ __('receiving.movement.user') }}">{{ $movement->user?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($movements->hasPages())
            <div class="pk-pager">{{ $movements->links() }}</div>
        @endif
    </section>
</div>
@endsection
