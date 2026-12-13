@extends('layouts.app')
@section('title', __('pickups.title'))
@push('styles')
    @include('pickups.styles')
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
<div class="pickup-page pk-index">
    <header class="pk-hero">
        <span class="pk-hero-icon"><x-icon name="truck"/></span>
        <div class="pk-hero-copy">
            <h1>{{ __('pickups.title') }} <span class="pk-count">{{ $pickups->total() }}</span></h1>
        </div>
    </header>

    <section class="panel pk-panel">
        @if($pickups->isEmpty())
            <div class="empty-state pk-empty">
                <span class="pk-empty-icon"><x-icon name="truck"/></span>
                <h3>{{ __('pickups.empty') }}</h3>
            </div>
        @else
            <div class="table-wrap">
                <table class="pk-table">
                    <thead><tr>
                        @foreach(['pickups.number','dashboard.order','procurement.vendor','pickups.target','pickups.driver','dashboard.status'] as $column)
                            <th scope="col">{{ __($column) }}</th>
                        @endforeach
                        <th scope="col" class="pk-go-col"><span class="sr-only">{{ __('pickups.details') }}</span></th>
                    </tr></thead>
                    <tbody>
                        @foreach($pickups as $pickup)
                            @php($vendor = $pickup->origin['name_'.$locale] ?? null)
                            @php($overdue = $pickup->due_at && $pickup->due_at->isPast() && $pickup->status !== 'cancelled')
                            <tr @class(['pk-row', 'is-'.$pickup->status])>
                                <td data-label="{{ __('pickups.number') }}">
                                    <a class="pk-link" href="{{ route('pickups.show',$pickup) }}">
                                        <span class="pk-link-icon"><x-icon name="box"/></span>
                                        <bdi>{{ $pickup->number }}</bdi>
                                    </a>
                                </td>
                                <td data-label="{{ __('dashboard.order') }}">@if($pickup->isReturn())<span class="pk-chip pk-chip-return">{{ __('returns.pickup_return') }}</span>@elseif($pickup->orderNumber())<span class="pk-chip"><bdi>{{ $pickup->orderNumber() }}</bdi></span>@else<span class="pk-chip">{{ __('returns.pickup_replacement') }}</span>@endif</td>
                                <td data-label="{{ __('procurement.vendor') }}">
                                    <span class="pk-person">
                                        <span class="pk-avatar" aria-hidden="true">{{ $vendor ? mb_substr($vendor, 0, 1) : '?' }}</span>
                                        <span class="pk-person-name">{{ $vendor ?? '—' }}</span>
                                    </span>
                                </td>
                                <td data-label="{{ __('pickups.target') }}">
                                    @if($pickup->due_at)
                                        <span @class(['pk-due', 'is-overdue' => $overdue])>
                                            <x-icon name="clock"/>
                                            <span>{{ $pickup->due_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</span>
                                        </span>
                                    @else
                                        <span class="pk-muted">{{ __('pickups.no_sla') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('pickups.driver') }}">
                                    @if($pickup->shippingCompany)
                                        <span class="pk-person">
                                            <span class="pk-avatar pk-avatar-carrier" aria-hidden="true"><x-icon name="truck" size="14"/></span>
                                            <span>
                                                <span class="pk-person-name">{{ $pickup->shippingCompany->name() }}</span>
                                                <span class="pk-track">
                                                    @if($link = $pickup->trackingLink())
                                                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" title="{{ __('pickups.track') }}"><bdi>{{ $pickup->tracking_number }}</bdi></a>
                                                    @else
                                                        <bdi>{{ $pickup->tracking_number }}</bdi>
                                                    @endif
                                                </span>
                                            </span>
                                        </span>
                                    @elseif($pickup->courier)
                                        <span class="pk-person">
                                            <span class="pk-avatar pk-avatar-courier" aria-hidden="true">{{ mb_substr($pickup->courier->name, 0, 1) }}</span>
                                            <span class="pk-person-name">{{ $pickup->courier->name }}</span>
                                        </span>
                                    @else
                                        <span class="pk-muted">—</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('dashboard.status') }}"><span class="pickup-state pk-state {{ $pickup->status }}">{{ __('pickups.'.$pickup->status) }}</span>@if($pickup->reassign_requested_at)<span class="pk-track">{{ __('pickups.events.reassign_requested') }}</span>@endif</td>
                                <td class="pk-go" aria-hidden="true"><x-icon name="chevron"/></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($pickups->hasPages())
            <div class="pk-pager">{{ $pickups->links() }}</div>
        @endif
    </section>
</div>
@endsection
