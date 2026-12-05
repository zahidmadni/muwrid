@extends('layouts.admin')
@php($title = $plan->exists ? __('dashboard.edit_pricing_plan') : __('dashboard.add_plan'))
@section('title', $title)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-pricing-editor.css') }}?v={{ filemtime(public_path('css/admin-pricing-editor.css')) }}">
@endpush

@if($changes !== null)
    @push('scripts')
        <script src="{{ asset('js/admin-plan-history.js') }}?v={{ filemtime(public_path('js/admin-plan-history.js')) }}" defer></script>
    @endpush
@endif

@section('content')
<div class="pricing-editor">
    <header class="plan-form-heading">
        <a href="{{ route('admin.pricing.index') }}" class="plan-form-back">
            <x-icon class="pricing-editor-directional" name="chevron" size="15"/> {{ __('dashboard.back_to_plans') }}
        </a>
        <div class="pricing-editor-intro">
            <h1>{{ $title }}</h1>
            @if($plan->exists)
                <p>{{ $arabic ? $plan->name_ar : $plan->name_en }} · <bdi>{{ $plan->code }}</bdi></p>
            @endif
        </div>
    </header>

    <form method="POST" class="plan-form" action="{{ $plan->exists ? route('admin.pricing.plans.update', $plan) : route('admin.pricing.plans.store') }}">
        @csrf
        @if($plan->exists) @method('PUT') @endif

        <div class="plan-form-main">
            <section class="pricing-editor-section plan-form-panel">
                <h2>{{ __('dashboard.plan_details') }}</h2>
                <div class="plan-form-fields">
                    @foreach(['name' => [__('dashboard.name'), 120], 'audience' => [__('dashboard.audience'), 200], 'action' => [__('dashboard.button_label'), 80]] as $field => [$label, $max])
                        @foreach($languages as $locale => $language)
                            @php($name = $field.'_'.$locale)
                            <label>{{ $label }} · {{ $language }}
                                <input name="{{ $name }}" value="{{ old($name, $plan->{$name}) }}" maxlength="{{ $max }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required>
                            </label>
                        @endforeach
                    @endforeach
                    @unless($plan->exists)
                        <label>{{ __('dashboard.package_code') }}
                            <input name="code" value="{{ old('code') }}" maxlength="50" placeholder="team-pro" pattern="[a-z0-9]+(-[a-z0-9]+)*" dir="ltr" required>
                        </label>
                    @endunless
                    <label>{{ __('dashboard.display_order') }}
                        <input name="position" type="number" min="0" max="999999" value="{{ old('position', $plan->position) }}" required>
                    </label>
                </div>
            </section>

            <section class="pricing-editor-section plan-form-panel">
                <h2>{{ __('dashboard.pricing_and_visibility') }}</h2>
                <div class="plan-form-fields">
                    <label>{{ __('dashboard.annual_price_in_saudi_riyals') }}
                        <input name="price" type="number" min="0" max="9999999" step="1" value="{{ old('price', $plan->price) }}" required>
                    </label>
                    <label>{{ __('dashboard.package_credit_limit_sar') }}
                        <input name="credit_limit" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('credit_limit', $plan->credit_limit ?? 0) }}" required>
                    </label>
                    <label class="plan-form-switch">
                        <input type="hidden" name="price_from" value="0">
                        <input type="checkbox" role="switch" name="price_from" value="1" @checked(old('price_from', $plan->price_from))>
                        <span>{{ __('dashboard.display_as_a_starting_price') }}</span>
                    </label>
                </div>
            </section>

            <section class="pricing-editor-section plan-form-panel">
                <h2>{{ __('dashboard.comparison_table') }}</h2>
                <div class="plan-form-fields">
                    <label>{{ __('dashboard.user_limit') }}
                        <input name="user_limit" type="number" min="1" max="999999" value="{{ old('user_limit', $plan->user_limit) }}">
                        <small>{{ __('dashboard.leave_blank_for_unlimited_users') }}</small>
                    </label>
                    <label>{{ __('dashboard.inventory_location_limit') }}
                        <input name="inventory_limit" type="number" min="0" max="999999" value="{{ old('inventory_limit', $plan->inventory_limit ?? 0) }}" required>
                    </label>
                    @foreach($rows as $key => [$label, $labelAr])
                        <label>{{ $arabic ? $labelAr : $label }}
                            <select name="comparison[{{ $key }}]" required>
                                @foreach($values as $value => $valueAr)
                                    <option value="{{ $value }}" @selected(old('comparison.'.$key, $plan->comparison[$key] ?? 'No') === $value)>{{ $arabic ? $valueAr : $value }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="pricing-editor-section plan-form-panel">
                <h2>{{ __('dashboard.plan_benefits') }}</h2>
                <p>{{ __('dashboard.features_one_per_line') }}</p>
                <div class="plan-form-fields">
                    @foreach($languages as $locale => $language)
                        <label>{{ $language }}
                            <textarea name="features_{{ $locale }}" rows="6" maxlength="5000" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" required>{{ old('features_'.$locale, implode("\n", array_column($plan->features ?? [], $locale === 'ar' ? 1 : 0))) }}</textarea>
                        </label>
                    @endforeach
                </div>
            </section>
            @if($changes !== null)
                @include('admin.pricing.plan-history')
            @endif
        </div>

        <aside class="pricing-editor-section plan-form-panel plan-form-publishing">
            <h2>{{ __('dashboard.plan_publishing') }}</h2>
            <label class="plan-form-switch">
                <input type="hidden" name="active" value="0">
                <input type="checkbox" role="switch" name="active" value="1" @checked(old('active', $plan->isActive()))>
                <span>{{ __('dashboard.active') }}</span>
            </label>
            <label class="plan-form-switch">
                <input type="hidden" name="featured" value="0">
                <input type="checkbox" role="switch" name="featured" value="1" @checked(old('featured', $plan->featured))>
                <span>{{ __('dashboard.recommend_this_plan') }}</span>
            </label>
            <button class="btn btn-primary plan-form-save" type="submit"><x-icon name="check" size="17"/> {{ __('dashboard.save_plan') }}</button>
            <a class="pricing-editor-preview" href="{{ route('admin.pricing.index') }}">{{ __('dashboard.cancel') }}</a>
        </aside>
    </form>

    @if($plan->exists)
        @include('admin.pricing.delete-entry', ['deleteUrl' => route('admin.pricing.plans.destroy', $plan)])
    @endif
</div>
@endsection
