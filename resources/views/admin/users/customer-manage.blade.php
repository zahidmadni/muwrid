{{-- Only included for staff who may manage the account. --}}
<dialog id="customer-manage" class="subscription-action-dialog" aria-labelledby="customer-manage-title" data-failure="{{ __('buyer-directory.request_error') }}" @if($errors->hasAny(['name', 'company', 'mobile', 'address'])) data-dialog-auto-open @endif>
    <header>
        <div class="subscription-dialog-heading">
            <span class="subscription-dialog-icon"><x-icon name="users" size="21"/></span>
            <div><h2 id="customer-manage-title">{{ __('buyer-directory.manage') }}</h2><p data-customer-live="title"><bdi>{{ $member->name }}</bdi></p></div>
        </div>
        <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="18"/></button>
    </header>
    <form method="POST" action="{{ route('admin.buyers.update-details', $member->id) }}" class="form-stack">
        @csrf
        @method('PUT')
        <div class="subscription-dialog-fields">
            @foreach([['name', 'text', 100, true, $member->name], ['company', 'text', 150, true, $member->company->name], ['mobile', 'tel', 32, false, $member->mobile]] as [$field, $type, $max, $required, $value])
                <label>{{ __('buyer-directory.'.$field) }}
                    <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $value) }}" maxlength="{{ $max }}" autocomplete="off" @if($type !== 'text') dir="ltr" @endif @required($required) @error($field) aria-invalid="true" @enderror>
                    @error($field)<span class="subscription-field-error" role="alert">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <label>{{ __('buyer-directory.email') }}
                <input class="customer-fixed" type="email" value="{{ $member->email }}" dir="ltr" readonly>
            </label>
        </div>
        <label>{{ __('buyer-directory.address') }}
            <textarea name="address" rows="2" maxlength="2000" autocomplete="off" dir="auto">{{ old('address', $member->address) }}</textarea>
            @error('address')<span class="subscription-field-error" role="alert">{{ $message }}</span>@enderror
        </label>
        <div class="customer-password" data-temporary-password="{{ route('admin.buyers.temporary-password', $member->id) }}" @if($hasTemporaryPassword) data-has-password @endif>
            <label for="current-temporary-password" data-when="password" @unless($hasTemporaryPassword) hidden @endunless>{{ __('buyer-directory.temporary_password') }}</label>
            <div class="customer-password-field" data-when="password" @unless($hasTemporaryPassword) hidden @endunless>
                <input id="current-temporary-password" type="text" value="••••••••" dir="ltr" readonly>
                <button type="button" data-copy="#current-temporary-password" data-copied-label="{{ __('buyer-directory.copied') }}" aria-label="{{ __('buyer-directory.copy') }}" title="{{ __('buyer-directory.copy') }}" disabled><x-icon name="copy" size="18"/><x-icon name="check" size="18"/></button>
            </div>
            <span class="customer-password-label" data-when="none" @if($hasTemporaryPassword) hidden @endif>{{ __('buyer-directory.password') }}</span>
            <button type="button" class="btn btn-light" data-dialog-open="customer-reset-password">{{ __('buyer-directory.reset_action') }}</button>
        </div>
        <p class="subscription-field-error" data-form-error role="alert" hidden></p>
        <div class="subscription-dialog-footer subscription-dialog-edit-actions">
            <button type="button" class="btn btn-light" data-dialog-close>{{ __('buyer-directory.cancel') }}</button>
            <button class="btn btn-primary">{{ __('buyer-directory.save') }}</button>
        </div>
    </form>
</dialog>

<dialog id="customer-reset-password" class="subscription-action-dialog" aria-labelledby="customer-reset-title" aria-describedby="customer-reset-text">
    <header>
        <div class="subscription-dialog-heading">
            <span class="subscription-dialog-icon"><x-icon name="lock" size="21"/></span>
            <div><h2 id="customer-reset-title">{{ __('buyer-directory.reset_password') }}</h2><p><bdi>{{ $member->email }}</bdi></p></div>
        </div>
        <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="18"/></button>
    </header>
    <form method="POST" action="{{ route('admin.buyers.reset-password', $member->id) }}" class="form-stack">
        @csrf
        <p id="customer-reset-text">{{ __('buyer-directory.reset_password_confirm') }}</p>
        <p class="subscription-field-error" data-form-error role="alert" hidden></p>
        <div class="subscription-dialog-footer subscription-dialog-edit-actions">
            <button type="button" class="btn btn-light" data-dialog-close>{{ __('buyer-directory.cancel') }}</button>
            <button class="btn btn-primary">{{ __('buyer-directory.reset_password') }}</button>
        </div>
    </form>
</dialog>
