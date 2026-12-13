@extends('layouts.admin')
@section('title', $task->number.' · '.__('fulfilment.picking'))
@push('styles')@include('admin.fulfilment._styles')@endpush
@push('scripts')<script src="{{ asset('js/picking.js') }}?v={{ filemtime(public_path('js/picking.js')) }}" defer></script>@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($editable = in_array($task->status, ['open', 'short'], true) && in_array($task->order->status, \App\Services\OutboundFulfilment::OPEN, true))
<div class="pickup-page grn-page grn-show ob-page">
    <a class="text-link" href="{{ route('admin.outbound.picking') }}">{{ __('fulfilment.picking') }}</a>
    <header class="pickup-id">
        <h1><bdi>{{ $task->number }}</bdi></h1>
        <span class="pickup-state ob-{{ $task->status }}">{{ __('fulfilment.status.'.$task->status) }}</span>
        <a class="text-link" href="{{ route('admin.orders.show', $task->order_id) }}"><bdi>{{ $task->order->number }}</bdi></a>
    </header>
    @if($task->status === 'short')
        <div class="pickup-alert" role="alert">
            <strong>{{ __('fulfilment.short_alert') }}</strong>
            @can('admin.orders')
                <form class="ob-inline" method="post" action="{{ route('admin.outbound.picking.shortage', $task->id) }}">
                    @csrf
                    <label>{{ __('fulfilment.shortage_note') }}<input name="note" required maxlength="1000"></label>
                    <button class="btn btn-light" data-confirm="{{ __('fulfilment.accept_shortage_confirm') }}">{{ __('fulfilment.accept_shortage') }}</button>
                </form>
            @else
                <small>{{ __('fulfilment.short_admin') }}</small>
            @endcan
        </div>
    @elseif($task->shortage_note)
        <div class="pickup-alert is-info" role="note"><strong>{{ __('fulfilment.shortage_accepted') }}</strong><p dir="auto">{{ $task->shortage_note }}</p></div>
    @endif
    @if($errors->any())<div class="pickup-alert" role="alert"><strong>{{ $errors->first() }}</strong></div>@endif
    <form class="grn-form" method="post" action="{{ route('admin.outbound.picking.save', $task->id) }}" data-pick-form>
        @csrf @method('put')
        @if($editable)
            <section class="panel grn-scan">
                <label class="grn-scan-input">
                    <span><x-icon name="search"/>{{ __('fulfilment.scan') }}</span>
                    <input type="text" autocomplete="off" autofocus inputmode="none" dir="ltr" placeholder="{{ __('receiving.scan_placeholder') }}" data-pick-scan
                        data-unknown="{{ __('fulfilment.scan_unknown') }}" data-found="{{ __('fulfilment.scan_found') }}" data-done="{{ __('fulfilment.scan_done') }}">
                </label>
                <p class="grn-scan-message" role="status" aria-live="polite" data-pick-message></p>
            </section>
        @endif
        @foreach($task->lines as $line)
            @php($codes = collect([$line->product?->sku, $line->product?->barcode])->filter()->map(fn ($c) => mb_strtolower($c))->implode('|'))
            <section class="panel grn-line" data-pick-line data-codes="{{ $codes }}" data-quantity="{{ $line->quantity }}">
                <div class="grn-line-head">
                    <div>
                        <strong>{{ $line->product?->name ?? $line->item?->name }}</strong>
                        <small><bdi>{{ $line->product?->sku ?? '—' }}</bdi> · {{ __('fulfilment.location') }}: <bdi>{{ $line->location?->code ?? __('fulfilment.no_location') }}</bdi></small>
                    </div>
                    <span class="grn-expected">{{ __('fulfilment.to_pick', ['count' => $line->quantity]) }}</span>
                </div>
                <label class="ob-picked">{{ __('fulfilment.picked') }}
                    <input type="number" name="picked[{{ $line->id }}]" min="{{ $line->picked }}" max="{{ $line->quantity }}" value="{{ old('picked.'.$line->id, $line->picked) }}" @disabled(! $editable) data-pick-count inputmode="numeric">
                </label>
                @if($line->short)<p class="grn-tally ob-short">{{ __('fulfilment.short_units', ['count' => $line->short]) }}</p>@endif
                @error('picked.'.$line->id)<p class="field-error">{{ $message }}</p>@enderror
            </section>
        @endforeach
        @if($editable)
            <div class="grn-actions">
                <button class="btn btn-light" name="action" value="save">{{ __('fulfilment.save_picks') }}</button>
                <button class="btn btn-primary" name="action" value="complete" data-confirm="{{ __('fulfilment.complete_confirm') }}">{{ __('fulfilment.complete_picking') }}</button>
            </div>
        @endif
    </form>
    <section class="panel">
        <dl class="grn-meta pickup-meta">
            <div><dt>{{ __('fulfilment.created_by') }}</dt><dd>{{ $task->creator?->name ?? '—' }} · {{ $task->created_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</dd></div>
            @if($task->completed_at)<div><dt>{{ __('fulfilment.completed_by') }}</dt><dd>{{ $task->completer?->name ?? '—' }} · {{ $task->completed_at->timezone($zone)->translatedFormat('d M Y · H:i') }}</dd></div>@endif
        </dl>
    </section>
</div>
@endsection
