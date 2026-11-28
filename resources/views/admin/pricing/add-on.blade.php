@extends('layouts.admin')
@section('title', $addOn->exists ? __('Edit pricing add-on') : __('Add add-on'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.pricing.index') }}" class="text-link">{{ __('Public pricing') }}</a><h1>{{ $addOn->exists ? __('Edit pricing add-on') : __('Add add-on') }}</h1></div></div>
<form method="POST" action="{{ $addOn->exists ? route('admin.pricing.add-ons.update', $addOn) : route('admin.pricing.add-ons.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($addOn->exists) @method('PUT') @endif
    <div class="form-grid">
        <label>{{ __('Name (English)') }}<input name="name_en" value="{{ old('name_en', $addOn->name_en) }}" maxlength="160" dir="ltr" required></label>
        <label>{{ __('Name (Arabic)') }}<input name="name_ar" value="{{ old('name_ar', $addOn->name_ar) }}" maxlength="160" dir="rtl" required></label>
        <label>{{ __('Category') }}
            <select name="group_id" required>
                @foreach($groups as $key => [$label, $labelAr])
                    <option value="{{ $key }}" @selected((string) old('group_id', $addOn->group_id) === (string) $key)>{{ app()->isLocale('ar') ? $labelAr : $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Price type') }}
            <select name="price_type" required>
                @foreach(['annual' => __('Annual'), 'fixed' => __('Fixed'), 'from' => __('Starting price'), 'quote' => __('Custom quotation')] as $key => $label)
                    <option value="{{ $key }}" @selected(old('price_type', $addOn->price_type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Price in SAR') }} <small>{{ __('Leave blank for custom quotations.') }}</small><input name="price" type="number" min="0" max="9999999" step="1" value="{{ old('price', $addOn->price) }}"></label>
        <label>{{ __('Display order') }}<input name="position" type="number" min="0" max="999999" value="{{ old('position', $addOn->position) }}" required></label>
    </div>
    <input type="hidden" name="published" value="0">
    <label class="checkbox-label"><input type="checkbox" name="published" value="1" @checked(old('published', $addOn->published))> {{ __('Show on public pricing') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('Save add-on') }}</button></div>
</form>
@if($addOn->exists)
    @include('admin.pricing.delete-entry', ['deleteUrl' => route('admin.pricing.add-ons.destroy', $addOn)])
@endif
@endsection
