@extends('layouts.admin')
@section('title', __('platform-access.add_buyer'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-customer-form.css') }}?v={{ filemtime(public_path('css/admin-customer-form.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/admin-customer-form.js') }}?v={{ filemtime(public_path('js/admin-customer-form.js')) }}" defer></script>
@endpush

@section('content')
@php
    $arabic = app()->isLocale('ar');
    $chosen = old('package', $freePackage);
    $canChoosePackage = auth()->user()->can('subscriptions.change-plan');
    $canSetExpiry = auth()->user()->can('subscriptions.renew');
    // The first four match the public sign-up form.
    $fields = [
        ['name', __('site.full_name'), 'text', 100, true, false],
        ['company', __('site.company_name'), 'text', 150, true, false],
        ['email', __('site.work_email'), 'email', 255, true, false],
        ['mobile', __('buyers.mobile'), 'tel', 32, false, false],
    ];
@endphp
<div class="cf">
    <a href="{{ route('admin.buyers.index') }}" class="cf-back"><x-icon name="arrow" size="16"/> {{ __('platform-access.buyers') }}</a>
    <header class="cf-header">
        <span class="cf-emblem"><x-icon name="users" size="26"/></span>
        <div>
            <h1>{{ __('platform-access.add_buyer') }}</h1>
            <p>{{ __('platform-access.add_buyer_description') }}</p>
        </div>
    </header>

    <form method="POST" action="{{ route('admin.users.store') }}" class="cf-layout" data-customer-form data-locale="{{ $arabic ? 'ar-u-ca-gregory' : 'en-GB' }}">
        @csrf
        <div class="cf-main">
            <section class="cf-card" aria-labelledby="cf-details">
                <header>
                    <span class="cf-emblem"><x-icon name="building" size="20"/></span>
                    <div><h2 id="cf-details">{{ __('buyer-directory.details_title') }}</h2><p>{{ __('buyer-directory.details_hint') }}</p></div>
                </header>
                <div class="cf-fields">
                    @foreach($fields as [$field, $label, $type, $max, $required, $wide])
                        <div @class(['cf-field', 'cf-wide' => $wide])>
                            <label for="cf-{{ $field }}">{{ $label }} @unless($required)<span>({{ __('buyer-directory.optional') }})</span>@endunless</label>
                            <input id="cf-{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" maxlength="{{ $max }}" autocomplete="off"
                                @if($type !== 'text') dir="ltr" autocapitalize="none" spellcheck="false" @else dir="auto" @endif
                                @required($required) @error($field) aria-invalid="true" aria-describedby="cf-error-{{ $field }}" @enderror>
                            @error($field)<small class="cf-error" id="cf-error-{{ $field }}">{{ $message }}</small>@enderror
                        </div>
                    @endforeach
                    <div class="cf-field cf-wide">
                        <label for="cf-address">{{ __('buyers.address') }} <span>({{ __('buyer-directory.optional') }})</span></label>
                        <textarea id="cf-address" name="address" rows="2" maxlength="2000" autocomplete="off" dir="auto" @error('address') aria-invalid="true" aria-describedby="cf-error-address" @enderror>{{ old('address') }}</textarea>
                        @error('address')<small class="cf-error" id="cf-error-address">{{ $message }}</small>@enderror
                    </div>
                </div>
            </section>

            @if($canChoosePackage || $canSetExpiry)
            <section class="cf-card" aria-labelledby="cf-plan">
                <header>
                    <span class="cf-emblem"><x-icon name="layers" size="20"/></span>
                    <div><h2 id="cf-plan">{{ __('buyer-directory.package_title') }}</h2><p>{{ __('buyer-directory.package_hint') }}</p></div>
                </header>
                @if($canChoosePackage)
                <fieldset class="cf-packages" @error('package') aria-describedby="cf-error-package" @enderror>
                    <legend class="cf-legend">{{ __('buyer-directory.package') }}</legend>
                    @foreach($packages as $package)
                        <label class="cf-package">
                            <input type="radio" name="package" value="{{ $package->code }}" data-name="{{ $arabic ? $package->name_ar : $package->name_en }}" required @checked($chosen === $package->code)>
                            <strong>{{ $arabic ? $package->name_ar : $package->name_en }}</strong>
                            <span class="cf-radio" aria-hidden="true"><x-icon name="check" size="13"/></span>
                            <small>{{ $arabic ? $package->audience_ar : $package->audience_en }}</small>
                            <span class="cf-price">@if($package->price_from)<span>{{ $arabic ? 'ابتداءً من' : 'From' }}</span>@endif <x-package-price :amount="$package->price"/></span>
                        </label>
                    @endforeach
                    @error('package')<small class="cf-error cf-wide" id="cf-error-package">{{ $message }}</small>@enderror
                </fieldset>
                @endif
                @if($canSetExpiry)
                <div class="cf-field">
                    <label for="cf-expires">{{ __('buyer-directory.expires_on') }}</label>
                    <input id="cf-expires" type="date" name="expires_on" value="{{ old('expires_on', $expiresOn) }}" min="{{ today()->toDateString() }}" required @error('expires_on') aria-invalid="true" @enderror aria-describedby="cf-expires-hint">
                    @error('expires_on')<small class="cf-error">{{ $message }}</small>@enderror
                    <small class="cf-hint" id="cf-expires-hint">{{ __('buyer-directory.expires_hint') }}</small>
                </div>
                @endif
            </section>
            @endif
        </div>

        <aside class="cf-aside" aria-label="{{ __('buyer-directory.summary') }}">
            <div class="cf-identity">
                <span class="cf-mark" data-summary="initials" data-empty="+" aria-hidden="true">+</span>
                <div>
                    <strong data-summary="name" data-empty="{{ __('platform-access.add_buyer') }}">{{ old('name') ?: __('platform-access.add_buyer') }}</strong>
                    <small data-summary="company" data-empty="{{ __('site.company_name') }}">{{ old('company') ?: __('site.company_name') }}</small>
                </div>
            </div>
            <dl class="cf-summary">
                <div><dt>{{ __('buyer-directory.role') }}</dt><dd>{{ \App\Support\UiText::role('Buyer') }}</dd></div>
                @if($canChoosePackage)<div><dt>{{ __('buyer-directory.package') }}</dt><dd data-summary="package" data-empty="—">—</dd></div>@endif
                @if($canSetExpiry)<div><dt>{{ __('buyer-directory.expires_on') }}</dt><dd data-summary="expires" data-empty="—">{{ old('expires_on', $expiresOn) }}</dd></div>@endif
            </dl>
            <div class="cf-submit">
                <button class="btn btn-primary">{{ __('buyer-directory.create') }} <x-icon name="arrow" size="18"/></button>
                <p><x-icon name="shield" size="17"/> <span>{{ __('buyer-directory.next_step') }}</span></p>
            </div>
        </aside>
    </form>
</div>
@endsection
