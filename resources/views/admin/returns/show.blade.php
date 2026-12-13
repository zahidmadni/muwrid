@extends('layouts.admin')
@section('title', $return->number)
@push('styles')
    @include('returns.styles')
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
@php($status = $return->status)
@php($act = fn (string $action) => route('admin.returns.act', [$return->id, $action]))
<div class="pickup-page grn-page">
    <a class="text-link" href="{{ route('admin.returns.index') }}">{{ __('returns.title') }}</a>
    <header class="pickup-id">
        <h1><bdi>{{ $return->number }}</bdi></h1>
        @include('returns.status', ['status' => $status])
    </header>
    @include('returns.stepper')
    @if($status === 'rejected')
        <div class="pickup-alert" role="alert">
            <strong>{{ __('returns.rejected_banner') }}</strong>
            @if($return->rejected_reason)<p dir="auto">{{ $return->rejected_reason }}</p>@endif
        </div>
    @endif
    <div class="rtn-layout">
        <div>
            @include('returns.details', ['fileRoute' => 'admin.returns.files.show', 'uploadRoute' => $status === 'closed' ? null : route('admin.returns.files.store', $return->id)])
        </div>
        <div>
            <section class="panel pickup-courier">
                <h2><x-icon name="settings"/>{{ __('returns.next_step') }}</h2>
                <p class="pickup-hint">{{ __('returns.hint.'.$status) }}</p>
                <div class="rtn-actions">
                    @if($status === 'requested')
                        <form method="post" action="{{ $act('send') }}">@csrf<button class="btn btn-primary pickup-big-btn">{{ __('returns.send') }}</button></form>
                    @elseif($status === 'pending_vendor_approval')
                        <details class="pickup-disclosure" @if($errors->has('response')) open @endif>
                            <summary>{{ __('returns.approve_behalf') }}</summary>
                            <form class="pickup-form" method="post" action="{{ $act('approve') }}">
                                @csrf
                                <label>{{ __('returns.behalf_note') }}<textarea name="response" rows="2" maxlength="2000" required>{{ old('response') }}</textarea></label>
                                @error('response')<small class="text-danger">{{ $message }}</small>@enderror
                                <button class="btn btn-primary pickup-big-btn">{{ __('returns.approve') }}</button>
                            </form>
                        </details>
                    @elseif($status === 'approved')
                        <form method="post" action="{{ $act('pickup') }}">@csrf<button class="btn btn-primary pickup-big-btn"><x-icon name="truck"/>{{ __('returns.generate_pickup') }}</button></form>
                    @elseif(in_array($status, ['pickup_generated', 'picked'], true) && $return->returnPickup)
                        <a class="btn btn-primary pickup-big-btn" href="{{ route('pickups.show', $return->returnPickup) }}"><x-icon name="truck"/>{{ __('returns.open_pickup') }}</a>
                    @elseif($status === 'returned_to_vendor' && $return->replacement_required)
                        <form class="pickup-form" method="post" action="{{ $act('replacement') }}">
                            @csrf
                            <label>{{ __('returns.note_optional') }}<textarea name="note" rows="2" maxlength="2000"></textarea></label>
                            <button class="btn btn-primary pickup-big-btn">{{ __('returns.request_replacement') }}</button>
                        </form>
                    @elseif($status === 'replacement_pending')
                        @if($return->replacementPickup)
                            <a class="btn btn-light pickup-big-btn" href="{{ route('pickups.show', $return->replacement_pickup_id) }}"><x-icon name="truck"/>{{ __('returns.open_replacement_pickup') }}</a>
                        @endif
                        <details class="pickup-disclosure">
                            <summary>{{ __('returns.mark_replacement_received') }}</summary>
                            <form class="pickup-form" method="post" action="{{ $act('replacement-received') }}">
                                @csrf
                                <label>{{ __('returns.note_optional') }}<textarea name="note" rows="2" maxlength="2000"></textarea></label>
                                <button class="btn btn-primary pickup-big-btn">{{ __('returns.mark_replacement_received') }}</button>
                            </form>
                        </details>
                    @endif
                    @if(in_array($status, ['replacement_received', 'rejected'], true) || ($status === 'returned_to_vendor' && ! $return->replacement_required))
                        <details class="pickup-disclosure is-primary" open>
                            <summary>{{ __('returns.close') }}</summary>
                            <form class="pickup-form" method="post" action="{{ $act('close') }}">
                                @csrf
                                <label>{{ __('returns.disposition') }}
                                    <select name="disposition" required>
                                        @foreach(\App\Models\VendorReturn::DISPOSITIONS as $disposition)
                                            <option value="{{ $disposition }}" @selected(old('disposition') === $disposition)>{{ __('returns.dispositions.'.$disposition) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label>{{ __('returns.cost') }}<input type="number" name="return_cost" min="0" step="0.01" value="{{ old('return_cost') }}"></label>
                                <label>{{ __('returns.note_optional') }}<textarea name="note" rows="2" maxlength="2000"></textarea></label>
                                @foreach(['disposition', 'return_cost'] as $field)@error($field)<small class="text-danger">{{ $message }}</small>@enderror @endforeach
                                <button class="btn btn-primary pickup-big-btn">{{ __('returns.close') }}</button>
                            </form>
                        </details>
                    @endif
                </div>
            </section>
            <section class="panel">
                <h2><x-icon name="layers"/>{{ __('returns.links') }}</h2>
                <dl class="rtn-links">
                    <div><dt>{{ __('procurement.vendor') }}</dt><dd>{{ $locale === 'ar' ? $return->vendor?->name_ar : $return->vendor?->name_en }}</dd></div>
                    <div><dt>{{ __('dashboard.order') }}</dt><dd>
                        @if($return->procurement?->order && auth()->user()->can('admin.orders'))
                            <a href="{{ route('orders.show', $return->procurement->order_id) }}"><bdi>{{ $return->procurement->order->number }}</bdi></a> · #{{ $return->procurement_id }}
                        @else
                            <bdi>{{ $return->procurement?->order?->number ?? '—' }}</bdi>
                        @endif
                    </dd></div>
                    @foreach(['inbound_pickup' => $return->inboundPickup, 'return_pickup' => $return->returnPickup, 'replacement_pickup' => $return->replacementPickup] as $label => $pickup)
                        <div><dt>{{ __('returns.'.$label) }}</dt><dd>
                            @if($pickup && auth()->user()->can('admin.orders'))<a href="{{ route('pickups.show', $pickup->id) }}"><bdi>{{ $pickup->number }}</bdi></a>@else<bdi>{{ $pickup?->number ?? '—' }}</bdi>@endif
                        </dd></div>
                    @endforeach
                    <div><dt>{{ __('receiving.number') }}</dt><dd>
                        @if($return->receivingNote)<a href="{{ route('admin.inbound.receiving-notes.show', $return->receiving_note_id) }}"><bdi>{{ $return->receivingNote->number }}</bdi></a>@else — @endif
                    </dd></div>
                    @can('catalog.products.view')
                    <div><dt>{{ __('returns.stock_moves') }}</dt><dd><a href="{{ route('admin.inventory.stock-movement', ['q' => $return->lines->first()?->product?->sku]) }}">{{ __('dashboard.stock_movement') }}</a></dd></div>
                    @endcan
                    <div><dt>{{ __('returns.created_by') }}</dt><dd>{{ $return->creator?->name ?? '—' }} · {{ $return->created_at->timezone($zone)->translatedFormat('d M Y') }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
</div>
@endsection
