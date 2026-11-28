@extends('layouts.admin')
@section('title', $plan->exists ? __('Edit pricing plan') : __('Add plan'))
@section('content')
<div class="page-heading"><div><a href="{{ route('admin.pricing.index') }}" class="text-link">{{ __('Public pricing') }}</a><h1>{{ $plan->exists ? __('Edit pricing plan') : __('Add plan') }}</h1></div></div>
<form method="POST" class="admin-form-grid" action="{{ $plan->exists ? route('admin.pricing.plans.update', $plan) : route('admin.pricing.plans.store') }}">
    @csrf
    @if($plan->exists) @method('PUT') @endif
    <section class="panel panel-body">
        <h2 class="admin-form-title">{{ __('Plan details') }}</h2>
        <div class="form-stack">
            @if(!$plan->exists)
                <label>{{ __('Package code') }}<input name="code" value="{{ old('code') }}" maxlength="50" placeholder="team-pro" pattern="[a-z0-9]+(-[a-z0-9]+)*" dir="ltr" required></label>
            @endif
            @foreach(['en' => 'English', 'ar' => 'Arabic'] as $locale => $language)
                <fieldset class="form-stack">
                    <legend>{{ __($language) }}</legend>
                    <label>{{ __('Name') }}<input name="name_{{ $locale }}" value="{{ old('name_'.$locale, $plan->{'name_'.$locale}) }}" maxlength="120" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required></label>
                    <label>{{ __('Audience') }}<input name="audience_{{ $locale }}" value="{{ old('audience_'.$locale, $plan->{'audience_'.$locale}) }}" maxlength="200" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required></label>
                    <label>{{ __('Button label') }}<input name="action_{{ $locale }}" value="{{ old('action_'.$locale, $plan->{'action_'.$locale}) }}" maxlength="80" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required></label>
                    <label>{{ __('Features, one per line') }}<textarea name="features_{{ $locale }}" rows="6" maxlength="5000" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required>{{ old('features_'.$locale, implode("\n", array_column($plan->features ?? [], $locale === 'ar' ? 1 : 0))) }}</textarea></label>
                </fieldset>
            @endforeach
        </div>
    </section>
    <div class="admin-form-aside">
        <section class="panel panel-body form-stack">
            <h2 class="admin-form-title">{{ __('Pricing and visibility') }}</h2>
            <label>{{ __('Annual price in Saudi riyals') }}<input name="price" type="number" min="0" max="9999999" step="1" value="{{ old('price', $plan->price) }}" required></label>
            <label>{{ __('User limit') }} <small>{{ __('Leave blank for unlimited users.') }}</small><input name="user_limit" type="number" min="1" max="999999" value="{{ old('user_limit', $plan->user_limit) }}"></label>
            <label>{{ __('Inventory location limit') }}<input name="inventory_limit" type="number" min="0" max="999999" value="{{ old('inventory_limit', $plan->inventory_limit ?? 0) }}" required></label>
            <label>{{ __('Display order') }}<input name="position" type="number" min="0" max="999999" value="{{ old('position', $plan->position) }}" required></label>
            @foreach(['price_from' => __('Display as a starting price'), 'featured' => __('Recommend this plan'), 'published' => __('Show on public pricing')] as $field => $label)
                <input type="hidden" name="{{ $field }}" value="0">
                <label class="checkbox-label"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $plan->{$field}))> {{ $label }}</label>
            @endforeach
            <button class="btn btn-primary" type="submit">{{ __('Save plan') }}</button>
        </section>
        <section class="panel panel-body form-stack">
            <h2 class="admin-form-title">{{ __('Comparison table') }}</h2>
            @foreach($rows as $key => [$label, $labelAr])
                <label>{{ app()->isLocale('ar') ? $labelAr : $label }}
                    <select name="comparison[{{ $key }}]" required>
                        @foreach($values as $value => $valueAr)
                            <option value="{{ $value }}" @selected(old('comparison.'.$key, $plan->comparison[$key] ?? 'No') === $value)>{{ app()->isLocale('ar') ? $valueAr : $value }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </section>
    </div>
</form>
@if($plan->exists)
    @include('admin.pricing.delete-entry', ['deleteUrl' => route('admin.pricing.plans.destroy', $plan)])
@endif
@endsection
