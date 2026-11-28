@extends('layouts.auth')

@section('title', __('Sign in'))
@section('auth-body-class', 'mawrid-auth-page')

@section('auth-shell')
<x-auth-workspace :heading="__('Sign in')" :description="__('Access your Mawrid workspace with your work email.')" feedback-id="login-feedback">
    <form method="POST" action="{{ route('login') }}" class="mawrid-auth-form">
        @csrf
        <label for="login-email">{{ __('Email address') }}
            <input type="email" id="login-email" name="email" value="{{ old('email') }}" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false" required
                @if($errors->has('email')) aria-invalid="true" aria-describedby="login-feedback" @endif>
        </label>

        <label for="login-password">{{ __('Password') }}</label>
        <div class="mawrid-auth-password">
            <input type="password" id="login-password" name="password" dir="ltr" autocomplete="current-password" required
                @if($errors->has('password')) aria-invalid="true" aria-describedby="login-feedback" @endif>
            <button type="button" class="mawrid-auth-reveal" data-password-toggle aria-controls="login-password"
                data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}" aria-label="{{ __('Show password') }}">
                <x-icon name="eye" size="19"/>
            </button>
        </div>

        <div class="mawrid-auth-options">
            <label class="mawrid-auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> {{ __('Remember me') }}</label>
            <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
        </div>

        <button type="submit" class="mawrid-auth-submit">
            {{ __('Sign in') }} <x-icon name="arrow" size="19"/>
        </button>
    </form>

    <div class="mawrid-auth-switch">
        <p>{{ __('New to Mawrid?') }}</p>
        <a href="{{ route('register') }}">{{ __('Start your free trial') }} <x-icon name="arrow" size="16"/></a>
    </div>
</x-auth-workspace>
@endsection
