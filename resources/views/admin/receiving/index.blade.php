@extends('layouts.admin')
@section('title', __('receiving.title'))
@push('styles')
    @include('pickups.styles')
    <link rel="stylesheet" href="{{ asset('css/receiving.css') }}?v={{ filemtime(public_path('css/receiving.css')) }}">
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
<div class="pickup-page pk-index grn-page">
    <header class="pk-hero">
        <span class="pk-hero-icon"><x-icon name="inbound"/></span>
        <div class="pk-hero-copy">
            <h1>{{ __('receiving.title') }} <span class="pk-count">{{ $notes->total() }}</span></h1>
            <p class="grn-sub">{{ __('receiving.subtitle') }}</p>
        </div>
    </header>

    @if($awaiting->isNotEmpty())
        <section class="panel grn-awaiting" aria-labelledby="grn-awaiting-title">
            <h2 id="grn-awaiting-title"><x-icon name="truck"/>{{ __('receiving.awaiting') }} <span class="pk-count">{{ $awaiting->count() }}</span></h2>
            <ul>
                @foreach($awaiting as $pickup)
                    <li>
                        <span>
                            <strong><bdi>{{ $pickup->number }}</bdi></strong>
                            <small>{{ $pickup->origin['name_'.$locale] ?? '—' }} · <bdi>{{ $pickup->procurement?->order?->number }}</bdi>
                                @if($pickup->delivered_at) · {{ $pickup->delivered_at->timezone($zone)->translatedFormat('d M · H:i') }}@endif</small>
                        </span>
                        <form method="post" action="{{ route('admin.inbound.receiving-notes.start', $pickup->id) }}">
                            @csrf
                            <button class="btn btn-primary">{{ __('receiving.receive') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <form class="grn-filters" method="get" action="{{ route('admin.inbound.receiving-notes') }}" role="search">
        <label>{{ __('receiving.search') }}
            <input type="search" name="q" maxlength="40" value="{{ $filters['q'] ?? '' }}" placeholder="GRN-" dir="ltr">
        </label>
        <label>{{ __('dashboard.status') }}
            <select name="status">
                <option value="">{{ __('receiving.all') }}</option>
                @foreach(['draft', 'completed'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ __('receiving.status.'.$status) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('procurement.vendor') }}
            <select name="vendor">
                <option value="">{{ __('receiving.all') }}</option>
                @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected((int) ($filters['vendor'] ?? 0) === $vendor->id)>{{ $locale === 'ar' ? $vendor->name_ar : $vendor->name_en }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-light">{{ __('receiving.filter') }}</button>
    </form>

    <section class="panel pk-panel">
        @if($notes->isEmpty())
            <div class="empty-state pk-empty">
                <span class="pk-empty-icon"><x-icon name="inbound"/></span>
                <h3>{{ __('receiving.empty') }}</h3>
            </div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['receiving.number', 'pickups.number', 'procurement.vendor', 'dashboard.status', 'receiving.received_by', 'receiving.date'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('receiving.open') }}</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach($notes as $note)
                        <tr class="pk-row">
                            <td data-label="{{ __('receiving.number') }}">
                                <a class="pk-link" href="{{ route('admin.inbound.receiving-notes.show', $note->id) }}">
                                    <span class="pk-link-icon"><x-icon name="file"/></span><bdi>{{ $note->number }}</bdi>
                                </a>
                                @if($note->hasDiscrepancy())<span class="grn-badge is-warn">{{ __('receiving.discrepancy') }}</span>@endif
                            </td>
                            <td data-label="{{ __('pickups.number') }}"><span class="pk-chip"><bdi>{{ $note->pickup?->number ?? '—' }}</bdi></span></td>
                            <td data-label="{{ __('procurement.vendor') }}">{{ $note->vendor ? ($locale === 'ar' ? $note->vendor->name_ar : $note->vendor->name_en) : '—' }}</td>
                            <td data-label="{{ __('dashboard.status') }}"><span class="pickup-state pk-state grn-{{ $note->status }}">{{ __('receiving.status.'.$note->status) }}</span></td>
                            <td data-label="{{ __('receiving.received_by') }}">{{ $note->receiver?->name ?? '—' }}</td>
                            <td data-label="{{ __('receiving.date') }}">{{ ($note->completed_at ?? $note->created_at)->timezone($zone)->translatedFormat('d M Y · H:i') }}</td>
                            <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($notes->hasPages())
            <div class="pk-pager">{{ $notes->links() }}</div>
        @endif
    </section>
</div>
@endsection
