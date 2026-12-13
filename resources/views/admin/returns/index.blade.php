@extends('layouts.admin')
@section('title', __('returns.title'))
@push('styles')
    @include('returns.styles')
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
<div class="pickup-page pk-index grn-page">
    <header class="pk-hero">
        <span class="pk-hero-icon"><x-icon name="transfer"/></span>
        <div class="pk-hero-copy">
            <h1>{{ __('returns.title') }} <span class="pk-count">{{ $returns->total() }}</span></h1>
            <p class="grn-sub">{{ __('returns.subtitle') }}</p>
        </div>
        <a class="btn btn-primary" style="margin-inline-start:auto" href="{{ route('admin.returns.create') }}">{{ __('returns.new') }}</a>
    </header>
    <form class="grn-filters" method="get" action="{{ route('admin.returns.index') }}" role="search">
        <label>{{ __('returns.search') }}
            <input type="search" name="q" maxlength="40" value="{{ $filters['q'] ?? '' }}" placeholder="RTN-" dir="ltr">
        </label>
        <label>{{ __('dashboard.status') }}
            <select name="status">
                <option value="">{{ __('receiving.all') }}</option>
                @foreach([...\App\Models\VendorReturn::FLOW, 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ __('returns.status.'.$status) }}</option>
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
        @if($returns->isEmpty())
            <div class="empty-state pk-empty">
                <span class="pk-empty-icon"><x-icon name="transfer"/></span>
                <h3>{{ __('returns.empty') }}</h3>
            </div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['returns.number', 'procurement.vendor', 'returns.reason', 'returns.quantity', 'dashboard.status', 'returns.created'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('returns.open') }}</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach($returns as $return)
                        <tr class="pk-row">
                            <td data-label="{{ __('returns.number') }}">
                                <a class="pk-link" href="{{ route('admin.returns.show', $return->id) }}"><span class="pk-link-icon"><x-icon name="transfer"/></span><bdi>{{ $return->number }}</bdi></a>
                            </td>
                            <td data-label="{{ __('procurement.vendor') }}">{{ $locale === 'ar' ? $return->vendor?->name_ar : $return->vendor?->name_en }}</td>
                            <td data-label="{{ __('returns.reason') }}">{{ __('returns.reasons.'.$return->reason) }}</td>
                            <td data-label="{{ __('returns.quantity') }}">{{ (int) $return->lines_sum_quantity }}</td>
                            <td data-label="{{ __('dashboard.status') }}">@include('returns.status', ['status' => $return->status])</td>
                            <td data-label="{{ __('returns.created') }}">{{ $return->created_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</td>
                            <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($returns->hasPages())
            <div class="pk-pager">{{ $returns->links() }}</div>
        @endif
    </section>
</div>
@endsection
