@extends('layouts.admin')
@section('title', __('vendors.edit'))
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-vendor-form.css') }}?v={{ filemtime(public_path('css/admin-vendor-form.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/admin-vendor-locations.js') }}?v={{ filemtime(public_path('js/admin-vendor-locations.js')) }}" defer></script>
@endpush

@section('content')
@php
    $sections = [
        ['business_details', 'building', [
            'name_en' => [$vendor->name_en, 'text', 255, true, 'ltr', null],
            'name_ar' => [$vendor->name_ar, 'text', 255, true, 'rtl', null],
            'commercial_registration' => [$vendor->commercial_registration, 'text', 255, false, 'ltr', null],
            'vat_number' => [$vendor->vat_number, 'text', 255, false, 'ltr', null],
            'address' => [$vendor->address, 'textarea', 2000, false, 'auto', 'street-address'],
        ]],
        ['primary_contact', 'users', [
            'contact_name' => [$vendor->account?->name, 'text', 100, true, 'auto', 'name'],
            'contact_role' => [$vendor->contact_role, 'text', 100, false, 'auto', 'organization-title'],
            'business_email' => [$vendor->business_email, 'email', 255, false, 'ltr', 'email'],
            'whatsapp' => [$vendor->whatsapp, 'tel', 32, false, 'ltr', null],
            'mobile' => [$vendor->mobile, 'tel', 32, true, 'ltr', 'tel'],
        ]],
        ['pickup', 'bag', [
            'latitude' => [$vendor->latitude, 'number', null, false, 'ltr', null],
            'longitude' => [$vendor->longitude, 'number', null, false, 'ltr', null],
            'pickup_sla_minutes' => [$vendor->pickup_sla_minutes, 'number', null, false, 'ltr', null],
        ]],
        ['internal', 'shield', [
            'internal_notes' => [$vendor->internal_notes, 'textarea', 5000, false, 'auto', null],
        ]],
    ];
@endphp

<div class="vendor-editor">
    <header class="vendor-editor-heading">
        <div class="vendor-editor-heading-copy">
            <a class="vendor-editor-back" href="{{ route('admin.vendors.index') }}">
                <x-icon name="chevron" size="15"/> {{ __('vendors.title') }}
            </a>
            <h1>{{ __('vendors.edit') }}</h1>
            <p>{{ app()->isLocale('ar') ? $vendor->name_ar : $vendor->name_en }}</p>
        </div>
    </header>

    <nav class="vendor-editor-nav" aria-label="{{ __('vendors.form_sections') }}">
        @foreach($sections as [$section, $icon])
            <a href="#vendor-{{ $section }}"><x-icon :name="$icon" size="16"/> {{ __('vendors.'.$section) }}</a>
        @endforeach
        <a href="#vendor-attachments-heading"><x-icon name="file" size="16"/> {{ __('vendors.attachments') }}</a>
        <a href="#vendor-access-heading"><x-icon name="lock" size="16"/> {{ __('vendors.access') }}</a>
        <a href="#vendor-members-heading"><x-icon name="users" size="16"/> {{ __('vendors.users') }}</a>
    </nav>

    <form class="vendor-editor-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.vendors.update', $vendor) }}">
        @csrf
        @method('PUT')

        <div class="vendor-editor-main">
            @foreach($sections as [$section, $icon, $fields])
                <section class="vendor-editor-card" aria-labelledby="vendor-{{ $section }}">
                    <h2 id="vendor-{{ $section }}"><span><x-icon :name="$icon" size="18"/></span>{{ __('vendors.'.$section) }}</h2>
                    <div class="vendor-editor-fields">
                        @foreach($fields as $field => [$value, $type, $max, $required, $direction, $autocomplete])
                            @if($field === 'address')
                                @include('admin.vendors.locations')
                            @endif
                            @include('admin.vendors.field')
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="vendor-editor-card" aria-labelledby="vendor-attachments-heading">
                <h2 id="vendor-attachments-heading"><span><x-icon name="file" size="18"/></span>{{ __('vendors.attachments') }}</h2>
                <div class="vendor-editor-uploads">
                    @include('admin.vendors.attachments')
                </div>
            </section>
        </div>

        <section class="vendor-editor-card" aria-labelledby="vendor-access-heading">
            <h2 id="vendor-access-heading"><span><x-icon name="lock" size="18"/></span>{{ __('vendors.access') }}</h2>
            <div class="vendor-editor-fields">
                @include('admin.vendors.account-fields')
            </div>
        </section>

        <div class="vendor-editor-actions">
            <a class="btn btn-light" href="{{ route('admin.vendors.index') }}">{{ __('dashboard.cancel') }}</a>
            <button class="btn btn-primary" type="submit"><x-icon name="check" size="17"/> {{ __('vendors.save') }}</button>
        </div>
    </form>
    <div class="vendor-editor-members-panel">
        @include('admin.vendors.members')
    </div>
</div>
@endsection
