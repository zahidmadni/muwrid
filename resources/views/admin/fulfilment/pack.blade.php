@extends('layouts.admin')
@section('title', __('fulfilment.pack').' · '.$order->number)
@push('styles')@include('admin.fulfilment._styles')@endpush
@section('content')
<div class="pickup-page grn-page ob-page">
    <a class="text-link" href="{{ route('admin.outbound.packing') }}">{{ __('fulfilment.packing') }}</a>
    <header class="pickup-id">
        <h1>{{ __('fulfilment.pack') }} · <bdi>{{ $order->number }}</bdi></h1>
        @if($task)<span class="pickup-state ob-{{ $task->status }}"><bdi>{{ $task->number }}</bdi> · {{ __('fulfilment.status.'.$task->status) }}</span>@endif
    </header>
    @if(! $task || $task->status !== 'completed')
        <div class="pickup-alert" role="alert"><strong>{{ __('fulfilment.pick_first') }}</strong></div>
    @endif
    <form class="panel ob-pack" method="post" action="{{ route('admin.outbound.packing.store', $order->id) }}" enctype="multipart/form-data">
        @csrf
        <div class="ob-grid">
            <label>{{ __('fulfilment.cartons') }}<input type="number" name="cartons" min="1" max="10000" required value="{{ old('cartons', 1) }}" inputmode="numeric"></label>
            <label>{{ __('fulfilment.weight_kg') }}<input type="number" name="weight_kg" min="0" step="0.01" value="{{ old('weight_kg') }}" inputmode="decimal"></label>
            <label>{{ __('fulfilment.length_cm') }}<input type="number" name="length_cm" min="0" step="0.1" value="{{ old('length_cm') }}" inputmode="decimal"></label>
            <label>{{ __('fulfilment.width_cm') }}<input type="number" name="width_cm" min="0" step="0.1" value="{{ old('width_cm') }}" inputmode="decimal"></label>
            <label>{{ __('fulfilment.height_cm') }}<input type="number" name="height_cm" min="0" step="0.1" value="{{ old('height_cm') }}" inputmode="decimal"></label>
        </div>
        <label>{{ __('fulfilment.notes') }}<textarea name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea></label>
        <label class="pickup-camera"><span><x-icon name="camera"/>{{ __('fulfilment.photo_optional') }}</span><input type="file" name="photo" accept="image/*" capture="environment"></label>
        @if($errors->any())<p class="field-error">{{ $errors->first() }}</p>@endif
        <div class="grn-actions"><button class="btn btn-primary" @disabled(! $task || $task->status !== 'completed')>{{ __('fulfilment.save_packing') }}</button></div>
    </form>
</div>
@endsection
