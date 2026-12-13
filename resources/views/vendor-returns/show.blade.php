@extends('layouts.app')
@section('title', $return->number)
@push('styles')
    @include('returns.styles')
@endpush
@section('content')
@php($status = $return->status)
<div class="pickup-page grn-page">
    <a class="text-link" href="{{ route('vendor-returns.index') }}">{{ __('returns.vendor_title') }}</a>
    <header class="pickup-id">
        <h1><bdi>{{ $return->number }}</bdi></h1>
        @include('returns.status', ['status' => $status])
    </header>
    @include('returns.stepper')
    <div class="rtn-layout">
        <div>
            @include('returns.details', ['fileRoute' => 'vendor-returns.files.show', 'uploadRoute' => $status === 'closed' ? null : route('vendor-returns.files.store', $return->id)])
        </div>
        <div>
            <section class="panel pickup-courier">
                <h2><x-icon name="settings"/>{{ __('returns.next_step') }}</h2>
                <p class="pickup-hint">{{ __('returns.vendor_hint.'.$status) }}</p>
                @if($status === 'pending_vendor_approval')
                    <div class="rtn-actions">
                        <form method="post" action="{{ route('vendor-returns.respond', $return->id) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <button class="btn btn-primary pickup-big-btn"><x-icon name="check"/>{{ __('returns.vendor_approve') }}</button>
                        </form>
                        <details class="pickup-disclosure is-danger" @if($errors->has('response')) open @endif>
                            <summary>{{ __('returns.vendor_reject') }}</summary>
                            <form class="pickup-form" method="post" action="{{ route('vendor-returns.respond', $return->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <label>{{ __('returns.vendor_reject_reason') }}<textarea name="response" rows="3" maxlength="2000" required>{{ old('response') }}</textarea></label>
                                @error('response')<small class="text-danger">{{ $message }}</small>@enderror
                                <button class="btn btn-danger pickup-big-btn">{{ __('returns.vendor_reject') }}</button>
                            </form>
                        </details>
                    </div>
                @elseif($status === 'replacement_pending' && ! $return->replacement_pickup_id)
                    <form class="pickup-form" method="post" action="{{ route('vendor-returns.replacement-ready', $return->id) }}">
                        @csrf
                        <label>{{ __('returns.note_optional') }}<textarea name="note" rows="2" maxlength="2000"></textarea></label>
                        <button class="btn btn-primary pickup-big-btn">{{ __('returns.replacement_ready') }}</button>
                    </form>
                @endif
                @foreach(['return_pickup' => $return->returnPickup, 'replacement_pickup' => $return->replacementPickup] as $label => $pickup)
                    @if($pickup)
                        <p><a class="text-link" href="{{ route('pickups.show', $pickup->id) }}">{{ __('returns.'.$label) }} · <bdi>{{ $pickup->number }}</bdi></a></p>
                    @endif
                @endforeach
                @if($return->procurement?->order)
                    <p><a class="text-link" href="{{ route('orders.show', $return->procurement->order_id) }}">{{ __('dashboard.order') }} · <bdi>{{ $return->procurement->order->number }}</bdi></a></p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
