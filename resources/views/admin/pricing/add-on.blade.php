@extends('layouts.admin')
@section('title', $addOn->exists ? __('dashboard.edit_pricing_add_on') : __('dashboard.add_add_on'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.pricing.index') }}" class="text-link">{{ __('dashboard.public_pricing') }}</a><h2>{{ $addOn->exists ? __('dashboard.edit_pricing_add_on') : __('dashboard.add_add_on') }}</h2></div></div>
<form method="POST" action="{{ $addOn->exists ? route('admin.pricing.add-ons.update', $addOn) : route('admin.pricing.add-ons.store') }}" class="panel panel-body form-stack">
    @csrf
    @if($addOn->exists) @method('PUT') @endif
    <div class="form-grid">
        <label>{{ __('dashboard.name_english') }}<input name="name_en" value="{{ old('name_en', $addOn->name_en) }}" maxlength="160" dir="ltr" required></label>
        <label>{{ __('dashboard.name_arabic') }}<input name="name_ar" value="{{ old('name_ar', $addOn->name_ar) }}" maxlength="160" dir="rtl" required></label>
        <label>{{ __('dashboard.category') }}
            <select name="group_id" required>
                @foreach($groups as $key => [$label, $labelAr])
                    <option value="{{ $key }}" @selected((string) old('group_id', $addOn->group_id) === (string) $key)>{{ app()->isLocale('ar') ? $labelAr : $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('dashboard.price_type') }}
            <select name="price_type" required>
                @foreach(['annual' => __('dashboard.annual'), 'fixed' => __('dashboard.fixed'), 'from' => __('dashboard.starting_price'), 'quote' => __('dashboard.custom_quotation')] as $key => $label)
                    <option value="{{ $key }}" @selected(old('price_type', $addOn->price_type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span>{{ __('dashboard.price') }} <x-riyal-symbol/></span> <small>{{ __('dashboard.leave_blank_for_custom_quotations') }}</small><input name="price" type="number" min="0" max="9999999" step="1" value="{{ old('price', $addOn->price) }}"></label>
        <label>{{ __('dashboard.display_order') }}<input name="position" type="number" min="0" max="999999" value="{{ old('position', $addOn->position) }}" required></label>
    </div>
    <input type="hidden" name="published" value="0">
    <label class="checkbox-label"><input type="checkbox" name="published" value="1" @checked(old('published', $addOn->published))> {{ __('dashboard.show_on_public_pricing') }}</label>
    <div><button class="btn btn-primary" type="submit">{{ __('dashboard.save_add_on') }}</button></div>
</form>
@if($addOn->exists)
    @include('admin.pricing.delete-entry', ['deleteUrl' => route('admin.pricing.add-ons.destroy', $addOn)])
@endif
@endsection
