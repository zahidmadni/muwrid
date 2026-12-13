@extends('layouts.admin')
@section('title', __('returns.new'))
@push('styles')
    @include('returns.styles')
@endpush
@section('content')
@php($locale = app()->getLocale())
<div class="pickup-page grn-page">
    <a class="text-link" href="{{ route('admin.returns.index') }}">{{ __('returns.title') }}</a>
    <header class="pickup-id"><h1>{{ __('returns.new') }}</h1>@if($note)<span class="pk-chip"><bdi>{{ $note->number }}</bdi></span>@endif</header>

    @unless($vendor)
        <form class="panel grn-filters" method="get" action="{{ route('admin.returns.create') }}">
            <label>{{ __('procurement.vendor') }}
                <select name="vendor" required>
                    <option value="">—</option>
                    @foreach($vendors as $option)
                        <option value="{{ $option->id }}">{{ $locale === 'ar' ? $option->name_ar : $option->name_en }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary">{{ __('returns.choose_vendor') }}</button>
        </form>
    @else
        <form class="grn-form rtn-lines-form" method="post" action="{{ route('admin.returns.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="vendor_id" value="{{ $vendor->id }}">
            @if($note)<input type="hidden" name="receiving_note_id" value="{{ $note->id }}">@endif
            <section class="panel">
                <h2><x-icon name="box"/>{{ __('returns.lines') }} · {{ $locale === 'ar' ? $vendor->name_ar : $vendor->name_en }}</h2>
                <p class="pickup-hint">{{ __($note ? 'returns.lines_from_grn' : 'returns.lines_manual') }}</p>
                <div class="table-wrap">
                    <table class="grn-table">
                        <thead><tr><th>{{ __('buyer-order-details.product') }}</th><th>{{ __('buyer-order-details.sku') }}</th><th>{{ __($note ? 'returns.available_grn' : 'receiving.blocked_quantity') }}</th><th>{{ __('returns.quantity') }}</th></tr></thead>
                        <tbody>
                        @if($note)
                            @foreach($note->lines->filter(fn ($line) => $line->blocked() > 0) as $i => $line)
                                <tr>
                                    <td>{{ $line->product?->name }}</td><td><bdi>{{ $line->product?->sku }}</bdi></td>
                                    <td>{{ $line->blocked() }} <small>({{ __('receiving.counts.damaged') }} {{ $line->damaged }} · {{ __('receiving.counts.incorrect') }} {{ $line->incorrect }})</small></td>
                                    <td>
                                        <input type="hidden" name="lines[{{ $i }}][product_id]" value="{{ $line->product_id }}">
                                        <input type="hidden" name="lines[{{ $i }}][receiving_note_line_id]" value="{{ $line->id }}">
                                        <input type="number" min="0" max="{{ $line->blocked() }}" name="lines[{{ $i }}][quantity]" value="{{ old('lines.'.$i.'.quantity', $line->blocked()) }}" aria-label="{{ __('returns.quantity') }} {{ $line->product?->name }}">
                                        @error('lines.'.$i.'.quantity')<small class="text-danger">{{ $message }}</small>@enderror
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            @foreach($products as $i => $product)
                                <tr>
                                    <td>{{ $product->name }}</td><td><bdi>{{ $product->sku }}</bdi></td><td>{{ $product->blocked_quantity }}</td>
                                    <td>
                                        <input type="hidden" name="lines[{{ $i }}][product_id]" value="{{ $product->id }}">
                                        <input type="number" min="0" name="lines[{{ $i }}][quantity]" value="{{ old('lines.'.$i.'.quantity', 0) }}" aria-label="{{ __('returns.quantity') }} {{ $product->name }}">
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
                @error('lines')<small class="text-danger">{{ $message }}</small>@enderror
            </section>
            <section class="panel pickup-form">
                <h2><x-icon name="file"/>{{ __('returns.reason') }}</h2>
                <label>{{ __('returns.reason') }}
                    <select name="reason" required>
                        <option value="">—</option>
                        @foreach(\App\Models\VendorReturn::REASONS as $reason)
                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('returns.reasons.'.$reason) }}</option>
                        @endforeach
                    </select>
                </label>
                @error('reason')<small class="text-danger">{{ $message }}</small>@enderror
                <label>{{ __('returns.reason_note') }}
                    <textarea name="reason_note" rows="2" maxlength="2000" placeholder="{{ __('returns.reason_note_hint') }}">{{ old('reason_note') }}</textarea>
                </label>
                @error('reason_note')<small class="text-danger">{{ $message }}</small>@enderror
                <label>{{ __('returns.inspection_notes') }}
                    <textarea name="inspection_notes" rows="3" maxlength="2000">{{ old('inspection_notes', $note?->lines->pluck('notes')->filter()->implode("\n")) }}</textarea>
                </label>
                <label class="pickup-camera">
                    <span><x-icon name="camera"/>{{ __('returns.evidence') }}</span>
                    <input type="file" name="files[]" multiple accept="image/*,application/pdf" capture="environment">
                    <small class="pickup-hint">{{ __('returns.evidence_hint') }}</small>
                </label>
                @error('files')<small class="text-danger">{{ $message }}</small>@enderror
                @error('files.*')<small class="text-danger">{{ $message }}</small>@enderror
                <label class="grn-toggle"><input type="checkbox" name="replacement_required" value="1" @checked(old('replacement_required'))> <span>{{ __('returns.replacement_required') }}</span></label>
                <div class="grn-actions"><button class="btn btn-primary">{{ __('returns.create') }}</button></div>
            </section>
        </form>
    @endunless
</div>
@endsection
