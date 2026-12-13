@extends('layouts.admin')
@section('title', $note->number)
@push('styles')
    @include('pickups.styles')
    <link rel="stylesheet" href="{{ asset('css/receiving.css') }}?v={{ filemtime(public_path('css/receiving.css')) }}">
@endpush
@section('content')
@php($zone = config('procurement.timezone'))
@php($locale = app()->getLocale())
@php($done = $note->isCompleted())
<div class="pickup-page grn-page grn-show">
    <a class="text-link grn-noprint" href="{{ route('admin.inbound.receiving-notes') }}">{{ __('receiving.title') }}</a>
    <header class="pickup-id">
        <h1><bdi>{{ $note->number }}</bdi></h1>
        <span class="pickup-state grn-{{ $note->status }}">{{ __('receiving.status.'.$note->status) }}</span>
        @if($done && $note->hasDiscrepancy())<span class="grn-badge is-warn">{{ __('receiving.discrepancy') }}</span>@endif
        @if($done && $note->lines->sum(fn ($line) => $line->blocked()) > 0)
            <a class="btn btn-primary grn-noprint grn-print" href="{{ route('admin.returns.create', ['note' => $note->id]) }}"><x-icon name="transfer" size="16"/>{{ __('returns.create_from_grn') }}</a>
        @endif
        @if($done)
            <button type="button" class="btn btn-light grn-noprint grn-print" onclick="window.print()"><x-icon name="print" size="16"/>{{ __('receiving.print') }}</button>
        @endif
    </header>

    <section class="panel">
        <h2><x-icon name="file"/>{{ __('receiving.details') }}</h2>
        <dl class="grn-meta">
            <div><dt>{{ __('pickups.number') }}</dt><dd>
                @if($note->pickup && auth()->user()->can('admin.orders'))
                    <a class="text-link" href="{{ route('pickups.show', $note->pickup) }}"><bdi>{{ $note->pickup->number }}</bdi></a>
                @else
                    <bdi>{{ $note->pickup?->number ?? '—' }}</bdi>
                @endif
            </dd></div>
            <div><dt>{{ __('dashboard.order') }}</dt><dd><bdi>{{ $note->procurement?->order?->number ?? '—' }}</bdi></dd></div>
            <div><dt>{{ __('procurement.vendor') }}</dt><dd>{{ $note->vendor ? ($locale === 'ar' ? $note->vendor->name_ar : $note->vendor->name_en) : '—' }}</dd></div>
            <div><dt>{{ __('receiving.warehouse') }}</dt><dd>{{ $note->warehouse ? $note->warehouse->name.' · '.$note->warehouse->code : '—' }}</dd></div>
            <div><dt>{{ __('receiving.received_by') }}</dt><dd>{{ $note->receiver?->name ?? '—' }}</dd></div>
            <div><dt>{{ __('receiving.date') }}</dt><dd>{{ ($note->completed_at ?? $note->created_at)->timezone($zone)->translatedFormat('d M Y · H:i T') }}</dd></div>
        </dl>
    </section>

    @if($done)
        <section class="panel">
            <h2><x-icon name="box"/>{{ __('receiving.lines') }}</h2>
            <div class="table-wrap">
                <table class="grn-table">
                    <thead><tr>
                        <th>{{ __('buyer-order-details.product') }}</th><th>{{ __('buyer-order-details.sku') }}</th>
                        @foreach(['expected', 'accepted', 'damaged', 'incorrect', 'missing', 'excess'] as $count)
                            <th>{{ __('receiving.counts.'.$count) }}</th>
                        @endforeach
                        <th>{{ __('receiving.location') }}</th><th>{{ __('receiving.note') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach($note->lines as $line)
                        <tr @class(['is-flagged' => $line->hasDiscrepancy()])>
                            <td>{{ $line->product?->name }}</td><td><bdi>{{ $line->product?->sku }}</bdi></td>
                            <td>{{ $line->expected }}</td><td>{{ $line->accepted }}</td><td>{{ $line->damaged }}</td>
                            <td>{{ $line->incorrect }}</td><td>{{ $line->missing }}</td>
                            <td>{{ $line->excess }}@if($line->excess) <small>({{ __($line->accept_excess ? 'receiving.excess_stocked' : 'receiving.excess_not_stocked') }})</small>@endif</td>
                            <td><bdi>{{ $line->location?->code ?? '—' }}</bdi></td>
                            <td>
                                @if($line->notes)<span class="pickup-notes" dir="auto">{{ $line->notes }}</span>@endif
                                @if($line->photo_path)
                                    <a class="text-link grn-noprint" target="_blank" rel="noopener" href="{{ route('admin.inbound.receiving-notes.photo', [$note->id, $line->id]) }}">{{ __('receiving.view_photo') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($note->notes)
                <h3 class="grn-notes-title">{{ __('receiving.general_notes') }}</h3>
                <p class="pickup-notes" dir="auto">{{ $note->notes }}</p>
            @endif
            <p class="grn-sign">{{ __('receiving.signature') }}: ____________________</p>
        </section>
    @else
        <form method="post" action="{{ route('admin.inbound.receiving-notes.update', $note->id) }}" enctype="multipart/form-data" class="grn-form" data-grn-form>
            @csrf @method('PUT')
            <section class="panel grn-scan">
                <label class="grn-scan-input">
                    <span><x-icon name="barcode"/>{{ __('receiving.scan') }}</span>
                    <input type="text" autocomplete="off" autofocus inputmode="none" dir="ltr" placeholder="{{ __('receiving.scan_placeholder') }}" data-grn-scan
                        data-unknown="{{ __('receiving.scan_unknown') }}" data-found="{{ __('receiving.scan_found') }}">
                </label>
                <label class="grn-toggle"><input type="checkbox" data-grn-plus-one> <span>{{ __('receiving.scan_plus_one') }}</span></label>
                <p class="grn-scan-message" role="status" aria-live="polite" data-grn-message></p>
            </section>

            <section class="panel">
                <h2><x-icon name="settings"/>{{ __('receiving.warehouse') }}</h2>
                <label class="grn-warehouse">{{ __('receiving.warehouse') }}
                    <select name="warehouse_id" data-grn-warehouse>
                        <option value="">—</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) old('warehouse_id', $note->warehouse_id) === $warehouse->id)>{{ $warehouse->name }} · {{ $warehouse->code }}</option>
                        @endforeach
                    </select>
                </label>
                @if($warehouses->isEmpty())<p class="pickup-hint">{{ __('receiving.no_warehouses') }}</p>@endif
                @error('warehouse_id')<small class="text-danger">{{ $message }}</small>@enderror
                <p class="pickup-hint">{{ __('receiving.rules_hint') }}</p>
            </section>

            @foreach($note->lines as $line)
                @php($key = 'lines.'.$line->id)
                @php($product = $line->product)
                <section @class(['panel', 'grn-line', 'has-error' => $errors->has($key.'.*')]) data-grn-line data-codes="{{ collect([$product?->sku, $product?->barcode])->filter()->map(fn ($c) => mb_strtolower($c))->implode('|') }}" data-expected="{{ $line->expected }}">
                    <header class="grn-line-head">
                        <div>
                            <strong>{{ $product?->name }}</strong>
                            <small><bdi>{{ $product?->sku }}</bdi>@if($product?->barcode) · <bdi>{{ $product->barcode }}</bdi>@endif</small>
                        </div>
                        <span class="grn-expected">{{ __('receiving.counts.expected') }} <strong>{{ $line->expected }}</strong></span>
                    </header>
                    <div class="grn-counts">
                        @foreach(['accepted', 'damaged', 'incorrect', 'missing', 'excess'] as $count)
                            <label>{{ __('receiving.counts.'.$count) }}
                                <input type="number" min="0" max="1000000" required inputmode="numeric" name="{{ $key }}[{{ $count }}]" value="{{ old($key.'.'.$count, $line->$count) }}" data-grn-count="{{ $count }}">
                            </label>
                        @endforeach
                    </div>
                    <p class="grn-tally" data-grn-tally data-label="{{ __('receiving.tally') }}"></p>
                    @foreach(['accepted', 'notes', 'warehouse_location_id'] as $field)
                        @error($key.'.'.$field)<small class="text-danger">{{ $message }}</small>@enderror
                    @endforeach
                    <div class="grn-extra">
                        <label class="grn-toggle"><input type="checkbox" name="{{ $key }}[accept_excess]" value="1" @checked(old($key.'.accept_excess', $line->accept_excess))> <span>{{ __('receiving.accept_excess') }}</span></label>
                        <label>{{ __('receiving.location') }}
                            <select name="{{ $key }}[warehouse_location_id]" data-grn-location>
                                <option value="">—</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" data-warehouse="{{ $location->warehouse_id }}" @selected((int) old($key.'.warehouse_location_id', $line->warehouse_location_id) === $location->id)>{{ $location->code }} · {{ $location->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('receiving.note') }}
                            <textarea name="{{ $key }}[notes]" rows="2" maxlength="1000" placeholder="{{ __('receiving.note_hint') }}">{{ old($key.'.notes', $line->notes) }}</textarea>
                        </label>
                        <label class="pickup-camera">
                            <span><x-icon name="camera"/>{{ __('receiving.photo') }}</span>
                            <input type="file" name="photos[{{ $line->id }}]" accept="image/*" capture="environment">
                            @if($line->photo_path)
                                <a class="text-link" target="_blank" rel="noopener" href="{{ route('admin.inbound.receiving-notes.photo', [$note->id, $line->id]) }}">{{ __('receiving.view_photo') }}</a>
                            @endif
                        </label>
                        @error('photos.'.$line->id)<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                </section>
            @endforeach

            <section class="panel">
                <label>{{ __('receiving.general_notes') }}
                    <textarea name="notes" rows="3" maxlength="2000">{{ old('notes', $note->notes) }}</textarea>
                </label>
                <div class="grn-actions">
                    <button class="btn btn-light" name="action" value="draft">{{ __('receiving.save_draft') }}</button>
                    <button class="btn btn-primary" name="action" value="complete" data-confirm="{{ __('receiving.complete_confirm') }}">{{ __('receiving.complete') }}</button>
                </div>
            </section>
        </form>
    @endif
</div>
@endsection
@push('scripts')
    @unless($done)
        <script src="{{ asset('js/receiving.js') }}?v={{ filemtime(public_path('js/receiving.js')) }}" defer></script>
    @endunless
@endpush
