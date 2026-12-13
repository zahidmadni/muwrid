@extends('layouts.app')
@section('title', __('returns.vendor_title'))
@push('styles')
    @include('returns.styles')
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
<div class="pickup-page pk-index grn-page">
    <header class="pk-hero">
        <span class="pk-hero-icon"><x-icon name="transfer"/></span>
        <div class="pk-hero-copy">
            <h1>{{ __('returns.vendor_title') }} <span class="pk-count">{{ $returns->total() }}</span></h1>
            <p class="grn-sub">{{ __('returns.vendor_subtitle') }}</p>
        </div>
    </header>
    <section class="panel pk-panel">
        @if($returns->isEmpty())
            <div class="empty-state pk-empty">
                <span class="pk-empty-icon"><x-icon name="transfer"/></span>
                <h3>{{ __('returns.vendor_empty') }}</h3>
            </div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['returns.number', 'returns.reason', 'returns.quantity', 'dashboard.status', 'returns.created'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('returns.open') }}</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach($returns as $return)
                        <tr class="pk-row">
                            <td data-label="{{ __('returns.number') }}"><a class="pk-link" href="{{ route('vendor-returns.show', $return->id) }}"><span class="pk-link-icon"><x-icon name="transfer"/></span><bdi>{{ $return->number }}</bdi></a></td>
                            <td data-label="{{ __('returns.reason') }}">{{ __('returns.reasons.'.$return->reason) }}</td>
                            <td data-label="{{ __('returns.quantity') }}">{{ (int) $return->lines_sum_quantity }}</td>
                            <td data-label="{{ __('dashboard.status') }}">@include('returns.status', ['status' => $return->status])</td>
                            <td data-label="{{ __('returns.created') }}">{{ $return->created_at->timezone($zone)->translatedFormat('d M Y') }}</td>
                            <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($returns->hasPages())<div class="pk-pager">{{ $returns->links() }}</div>@endif
    </section>
</div>
@endsection
