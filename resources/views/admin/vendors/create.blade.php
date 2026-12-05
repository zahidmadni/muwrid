@extends('layouts.admin')
@section('title', __('vendors.add'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-vendor-form.css') }}?v={{ filemtime(public_path('css/admin-vendor-form.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/admin-vendor-locations.js') }}?v={{ filemtime(public_path('js/admin-vendor-locations.js')) }}" defer></script>
    <script src="{{ asset('js/admin-vendor-setup.js') }}?v={{ filemtime(public_path('js/admin-vendor-setup.js')) }}" defer></script>
@endpush

@section('content')
@php
    $identity = [
        'name_en' => ['text', 255, true, 'ltr', null],
        'name_ar' => ['text', 255, true, 'rtl', null],
    ];
    $contact = [
        'contact_name' => ['text', 100, true, 'auto', 'name'],
        'mobile' => ['tel', 32, true, 'ltr', 'tel'],
    ];
    $pasteColumns = [...array_keys($identity), ...array_keys($contact), 'email'];
    $extras = [
        ['location_pickup', [
            'address' => ['textarea', 2000, false, 'auto', 'street-address'],
            'latitude' => ['number', null, false, 'ltr', null],
            'longitude' => ['number', null, false, 'ltr', null],
            'pickup_sla_minutes' => ['number', null, false, 'ltr', null],
        ], ['premises_photo']],
        ['business_documents', [
            'commercial_registration' => ['text', 255, false, 'ltr', null],
            'vat_number' => ['text', 255, false, 'ltr', null],
        ], ['cr_document', 'logo']],
        ['contact_details', [
            'contact_role' => ['text', 100, false, 'auto', 'organization-title'],
            'business_email' => ['email', 255, false, 'ltr', 'email'],
            'whatsapp' => ['tel', 32, false, 'ltr', null],
        ], []],
        ['internal_notes', [
            'internal_notes' => ['textarea', 5000, false, 'auto', null],
        ], []],
    ];
@endphp

<div class="page-heading">
    <div>
        <a href="{{ route('admin.vendors.index') }}" class="text-link">{{ __('vendors.title') }}</a>
        <h2>{{ __('vendors.add') }}</h2>
        <p>{{ __('vendors.registration_intro') }}</p>
    </div>
</div>

<div class="vendor-create vendor-folio" data-vendor-create>
    <form class="vendor-register-form vendor-folio-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.vendors.store') }}">
        @csrf
        <section class="vendor-launch" data-vendor-launch hidden aria-labelledby="vendor-launch-title">
            <div class="vendor-launch-intro">
                <h2 id="vendor-launch-title">{{ __('vendors.registration_start') }}</h2>
                <p>{{ __('vendors.registration_start_intro') }}</p>
                <button type="button" class="btn btn-primary" data-start-manual>{{ __('vendors.registration_manual') }}</button>
            </div>
            <div class="vendor-launch-import">
                <x-icon name="file" size="26"/>
                <div>
                    <h3>{{ __('vendors.paste_vendor_row') }}</h3>
                    <p>{{ __('vendors.registration_import_intro') }}</p>
                    <button type="button" class="text-link" data-start-import>{{ __('vendors.registration_open_import') }}</button>
                </div>
            </div>
            <div class="vendor-launch-columns">
                <h3>{{ __('vendors.paste_fields_order') }}</h3>
                <ol>
                    @foreach($pasteColumns as $column)
                        <li><x-localized-number :value="$loop->iteration"/> <span>{{ __('vendors.'.$column) }}</span></li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="vendor-register-import" data-vendor-paste hidden aria-labelledby="vendor-paste-heading">
            <div class="vendor-paste-instructions">
                <h2 id="vendor-paste-heading">{{ __('vendors.paste_vendor_row') }}</h2>
                <p id="vendor-paste-order">
                    {{ __('vendors.paste_fields_order') }}
                    @foreach($pasteColumns as $column)
                        <span class="vendor-paste-column"><x-localized-number :value="$loop->iteration"/> {{ __('vendors.'.$column) }}</span>
                    @endforeach
                </p>
                <p>{{ __('vendors.paste_only_empty') }}</p>
            </div>
            <div class="vendor-paste-entry">
                <label for="vendor-paste-row" class="sr-only">{{ __('vendors.paste_row_label') }}</label>
                <textarea id="vendor-paste-row" data-paste-row rows="2" placeholder="{{ __('vendors.paste_row_hint') }}" maxlength="1200" aria-describedby="vendor-paste-order"></textarea>
                <button type="button" data-paste-apply>{{ __('vendors.apply_vendor_row') }} <x-icon name="arrow" size="16"/></button>
                <p role="status" data-paste-result data-invalid="{{ __('vendors.paste_invalid') }}" data-long="{{ __('vendors.paste_too_long') }}" data-applied="{{ __('vendors.paste_applied') }}" data-no-change="{{ __('vendors.paste_no_change') }}"></p>
                <button type="button" class="text-link vendor-launch-manual" data-import-manual hidden>{{ __('vendors.registration_manual') }}</button>
            </div>
        </section>

        <div class="vendor-entry" data-vendor-editor @if($errors->any() || session()->hasOldInput()) data-resume @endif>
            <div class="vendor-intake-actions">
                <span data-vendor-readiness data-required-count data-template="{{ __('vendors.registration_fields_complete') }}" hidden></span>
                <button type="button" class="text-link" data-next-required hidden>{{ __('vendors.next_required_field') }}</button>
                <a href="{{ route('admin.vendors.index') }}" class="text-link">{{ __('dashboard.cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('vendors.save') }}</button>
            </div>
            <div class="vendor-folio-tools">
                <div class="vendor-field-finder" data-vendor-finder hidden>
                    <x-icon name="search" size="19"/>
                    <label class="sr-only" for="vendor-field-query">{{ __('vendors.find_vendor_field') }}</label>
                    <input id="vendor-field-query" data-finder-query type="search" role="combobox" autocomplete="off"
                        aria-expanded="false" aria-autocomplete="list" aria-controls="vendor-field-results" aria-keyshortcuts="/" placeholder="{{ __('vendors.find_vendor_field') }}">
                    <kbd aria-hidden="true">/</kbd>
                    <ul id="vendor-field-results" data-finder-results role="listbox" aria-label="{{ __('vendors.find_vendor_field') }}" hidden></ul>
                    <span class="vendor-finder-message" role="status" data-finder-status data-empty="{{ __('vendors.no_vendor_fields') }}"></span>
                </div>
                <a class="vendor-folio-paste-link" href="#vendor-intake-extras-title">{{ __('vendors.registration_extras') }}</a>
                <a class="vendor-folio-paste-link" data-paste-jump href="#vendor-paste-heading" hidden>{{ __('vendors.paste_vendor_row') }}</a>
            </div>

            <p class="vendor-import-confirmation" data-import-confirmation role="status"></p>
            <div class="vendor-intake vendor-folio-fields">
                <section class="vendor-intake-row">
                    <h2>{{ __('vendors.business_details') }}</h2>
                    <div class="vendor-editor-fields">
                        @foreach($identity as $field => [$type, $max, $required, $direction, $autocomplete])
                            @include('admin.vendors.field', ['value' => null])
                        @endforeach
                    </div>
                </section>
                <section class="vendor-intake-row">
                    <h2>{{ __('vendors.primary_contact') }}</h2>
                    <div class="vendor-editor-fields">
                        @foreach($contact as $field => [$type, $max, $required, $direction, $autocomplete])
                            @include('admin.vendors.field', ['value' => null])
                        @endforeach
                    </div>
                </section>
                <section class="vendor-intake-row">
                    <h2>{{ __('vendors.access') }}</h2>
                    <div class="vendor-editor-fields">
                        <fieldset class="vendor-create-portal-mode">
                            <legend>{{ __('vendors.portal_setup') }}</legend>
                            <div class="vendor-create-mode-options">
                                @foreach([1 => ['lock', 'portal_enable_now', 'portal_enable_now_description'], 0 => ['clock', 'portal_setup_later', 'portal_setup_later_description']] as $value => [$icon, $label, $description])
                                    <label class="vendor-create-mode">
                                        <span class="vendor-create-mode-icon"><x-icon :name="$icon" size="20"/></span>
                                        <span><strong>{{ __('vendors.'.$label) }}</strong><small id="vendor-mode-{{ $value }}-description">{{ __('vendors.'.$description) }}</small></span>
                                        <input type="radio" name="is_active" value="{{ $value }}" aria-describedby="vendor-mode-{{ $value }}-description" @checked((string) old('is_active', 1) === (string) $value)>
                                    </label>
                                @endforeach
                            </div>
                            @error('is_active')<small class="text-danger">{{ $message }}</small>@enderror
                        </fieldset>
                        @include('admin.vendors.status-field')
                        @include('admin.vendors.account-fields', ['includeStatus' => false])
                    </div>
                </section>
            </div>

            <div class="vendor-intake-extras vendor-folio-fields">
                <h2 id="vendor-intake-extras-title" tabindex="-1">{{ __('vendors.registration_extras') }}</h2>
                <div data-intake-tabs class="vendor-intake-tabs" hidden aria-label="{{ __('vendors.registration_extras') }}" role="group">
                    @foreach(['location' => 'registration_location'] + collect($extras)->mapWithKeys(fn ($group) => [$group[0] => $group[0]])->all() as $key => $label)
                        <button type="button" data-intake-tab aria-pressed="false" aria-controls="vendor-intake-{{ $key }}">{{ __('vendors.'.$label) }}</button>
                    @endforeach
                </div>
                <section id="vendor-intake-location" class="vendor-intake-panel" data-intake-panel @if($errors->hasAny(['country_id', 'city_id'])) data-intake-error @endif>
                    <h2>{{ __('vendors.registration_location') }} <small>{{ __('vendors.registration_optional') }}</small></h2>
                    @include('admin.vendors.locations')
                </section>
                @foreach($extras as [$section, $fields, $attachments])
                    <section id="vendor-intake-{{ $section }}" class="vendor-intake-panel" data-intake-panel @if($errors->hasAny([...array_keys($fields), ...$attachments])) data-intake-error @endif>
                        <h2>{{ __('vendors.'.$section) }}</h2>
                        <div class="vendor-editor-fields">
                            @foreach($fields as $field => [$type, $max, $required, $direction, $autocomplete])
                                @include('admin.vendors.field', ['value' => null])
                            @endforeach
                            @if($section === 'contact_details')
                                <div class="vendor-register-copy-fields" data-copy-fields hidden>
                                    <button type="button" data-copy-source="email" data-copy-target="business_email">{{ __('vendors.use_portal_email') }}</button>
                                    <button type="button" data-copy-source="mobile" data-copy-target="whatsapp">{{ __('vendors.use_mobile_number') }}</button>
                                </div>
                            @endif
                            @if($attachments)
                                @include('admin.vendors.attachments', ['attachmentFields' => $attachments])
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </form>
</div>
@endsection
