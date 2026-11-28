@extends('layouts.auth')

@section('title', __('Start your free trial'))
@section('auth-body-class', 'mawrid-auth-page')

@section('auth-shell')
<x-auth-workspace :heading="__('Create your workspace')" :description="__('14 days free')" feedback-id="register-feedback" :wide="true"
    image="images/mawrid-registration-riyadh.webp" :image-width="1672" :image-height="941">
    <form method="POST" action="{{ route('register', request()->query('from') === 'quote' ? ['from' => 'quote'] : []) }}" class="mawrid-auth-form mawrid-auth-registration">
        @csrf
        <div class="mawrid-auth-field-pair">
            <label for="register-name">{{ __('Full name') }}
                <input id="register-name" name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="100"
                    @if($errors->has('name')) aria-invalid="true" aria-describedby="register-feedback" @endif>
            </label>
            <label for="register-company">{{ __('Company name') }}
                <input id="register-company" name="company" value="{{ old('company') }}" required autocomplete="organization" maxlength="150"
                    @if($errors->has('company')) aria-invalid="true" aria-describedby="register-feedback" @endif>
            </label>
        </div>

        <label for="register-email">{{ __('Work email') }}
            <input dir="ltr" type="email" id="register-email" name="email" value="{{ old('email') }}" required autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="255"
                @if($errors->has('email')) aria-invalid="true" aria-describedby="register-feedback" @endif>
        </label>

        <div class="mawrid-auth-field-pair">
            <div class="mawrid-auth-field">
                <label for="register-password">{{ __('Password') }}</label>
                <div class="mawrid-auth-password">
                    <input dir="ltr" type="password" id="register-password" name="password" required minlength="8" autocomplete="new-password"
                        aria-describedby="register-password-hint{{ $errors->has('password') ? ' register-feedback' : '' }}"
                        @if($errors->has('password')) aria-invalid="true" @endif>
                    <button type="button" class="mawrid-auth-reveal" data-password-toggle aria-controls="register-password"
                        data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}" aria-label="{{ __('Show password') }}">
                        <x-icon name="eye" size="19"/>
                    </button>
                </div>
            </div>
            <label for="register-password-confirmation">{{ __('Confirm password') }}
                <input dir="ltr" type="password" id="register-password-confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>
        </div>
        <p class="mawrid-auth-field-hint" id="register-password-hint">{{ __('8+ characters, uppercase, lowercase, and a number.') }}</p>

        <label class="mawrid-auth-terms">
            <input type="checkbox" name="terms" value="1" required @checked(old('terms'))
                @if($errors->has('terms')) aria-invalid="true" aria-describedby="register-feedback" @endif>
            <span>{{ __('I agree to the') }} <a href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('terms of use') }}</a>.</span>
        </label>

        <button type="submit" class="mawrid-auth-submit">
            {{ __('Create your free workspace') }} <x-icon name="arrow" size="19"/>
        </button>
        <p class="mawrid-auth-trial">{{ __('No credit card needed') }}</p>
    </form>

    <div class="mawrid-auth-switch">
        <p>{{ __('Already have an account?') }}</p>
        <a href="{{ route('login') }}">{{ __('Sign in') }} <x-icon name="arrow" size="16"/></a>
    </div>
</x-auth-workspace>
@endsection
