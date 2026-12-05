@extends('layouts.auth')

@section('title', __('site.sign_in'))
@section('auth-body-class', 'mawrid-auth-page')

@section('auth-shell')
<x-auth-workspace :heading="__('site.sign_in')" :description="__('site.access_your_mawrid_workspace_with_your_work_email')" feedback-id="login-feedback">
    <form method="POST" action="{{ route('login') }}" class="mawrid-auth-form">
        @csrf
        <label for="login-email">{{ __('site.email_address') }}
            <input type="email" id="login-email" name="email" value="{{ old('email') }}" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false" required
                @if($errors->has('email')) aria-invalid="true" aria-describedby="login-feedback" @endif>
        </label>

        <label for="login-password">{{ __('site.password') }}</label>
        <div class="mawrid-auth-password">
            <input type="password" id="login-password" name="password" dir="ltr" autocomplete="current-password" required
                @if($errors->has('password')) aria-invalid="true" aria-describedby="login-feedback" @endif>
            <button type="button" class="mawrid-auth-reveal" data-password-toggle aria-controls="login-password"
                data-show-label="{{ __('site.show_password') }}" data-hide-label="{{ __('site.hide_password') }}" aria-label="{{ __('site.show_password') }}">
                <x-icon name="eye" size="19"/>
            </button>
        </div>

        <div class="mawrid-auth-options">
            <label class="mawrid-auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> {{ __('site.remember_me') }}</label>
            <a href="{{ route('password.request') }}">{{ __('site.forgot_password') }}</a>
        </div>

        <button type="submit" class="mawrid-auth-submit">
            {{ __('site.sign_in') }} <x-icon name="arrow" size="19"/>
        </button>
    </form>

    <div class="mawrid-auth-switch">
        <p>{{ __('site.new_to_mawrid') }}</p>
        <a href="{{ route('register') }}">{{ __('site.start_your_free_trial') }} <x-icon name="arrow" size="16"/></a>
    </div>
</x-auth-workspace>
@endsection
