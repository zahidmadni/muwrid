<div class="vendor-editor-field vendor-editor-field-wide">
    <label for="vendor-email">{{ __('vendors.email') }} <span class="vendor-required-marker" aria-hidden="true">*</span></label>
    <input id="vendor-email" name="email" type="email" value="{{ old('email', $vendor->account?->email) }}" maxlength="255" dir="ltr" autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="vendor-error-email" @enderror>
    @error('email')<small id="vendor-error-email" class="text-danger">{{ $message }}</small>@enderror
</div>
@unless($vendor->exists)
    <p class="vendor-create-deferred vendor-editor-field-wide" data-portal-deferred hidden>{{ __('vendors.portal_deferred_notice') }}</p>
@endunless
@if($vendor->portal_setup_pending)
    <p class="vendor-editor-field-wide">{{ __('vendors.portal_password_required') }}</p>
@endif
@foreach([
    'password' => $vendor->exists ? 'vendors.new_password' : 'vendors.password',
    'password_confirmation' => 'vendors.confirm_password',
] as $field => $label)
    <div class="vendor-editor-field" @unless($vendor->exists) data-portal-password-field @endunless>
        <label for="vendor-{{ $field }}">{{ __($label) }}@unless($vendor->exists) <span class="vendor-required-marker" aria-hidden="true">*</span>@endunless</label>
        <input id="vendor-{{ $field }}" type="password" name="{{ $field }}" autocomplete="new-password" dir="ltr"
            @if($field === 'password') aria-describedby="vendor-password-rules @error($field) vendor-error-{{ $field }} @enderror" @endif
            @error($field) aria-invalid="true" @enderror>
        @if($field === 'password')
            <small id="vendor-password-rules">{{ __('vendors.password_rules') }}</small>
        @endif
        @error($field)<small id="vendor-error-{{ $field }}" class="text-danger">{{ $message }}</small>@enderror
    </div>
@endforeach
@unless($vendor->exists)
    <div class="vendor-create-password-tools vendor-editor-field-wide" data-password-tools hidden>
        <button type="button" class="vendor-create-password-button" data-generate-password>
            <x-icon name="spark" size="16"/> {{ __('vendors.generate_password') }}
        </button>
        <button type="button" class="vendor-create-password-button" data-toggle-password aria-pressed="false" aria-controls="vendor-password vendor-password_confirmation"
            data-show="{{ __('vendors.show_password') }}" data-hide="{{ __('vendors.hide_password') }}">{{ __('vendors.show_password') }}</button>
        <span class="vendor-create-password-feedback" data-password-feedback role="status"
            data-generated="{{ __('vendors.password_generated') }}" data-mismatch="{{ __('vendors.passwords_do_not_match') }}"></span>
    </div>
@endunless
@if($includeStatus ?? true)
    <div class="vendor-editor-statuses vendor-editor-field-wide">
        @if($vendor->exists)
        <div class="vendor-editor-field">
            <label for="vendor-is-active">{{ __('vendors.access_status') }}</label>
            <select id="vendor-is-active" name="is_active" @error('is_active') aria-invalid="true" aria-describedby="vendor-error-is-active" @enderror>
                <option value="1" @selected(old('is_active', $vendor->account?->is_active ?? true))>{{ __('vendors.enabled') }}</option>
                <option value="0" @selected(!old('is_active', $vendor->account?->is_active ?? true))>{{ __('vendors.disabled') }}</option>
            </select>
            @error('is_active')<small id="vendor-error-is-active" class="text-danger">{{ $message }}</small>@enderror
        </div>
        @endif

        @include('admin.vendors.status-field')
    </div>
@endif
