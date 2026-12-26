@extends('layouts.auth')

@section('title', __('password-change.title'))
@section('auth-body-class', 'mawrid-auth-page')

@section('auth-shell')
<x-auth-workspace :heading="__('password-change.title')" :description="__('password-change.intro')" feedback-id="password-change-feedback">
    <p>{{ __('password-change.intro') }}</p>
    <form method="POST" action="{{ route('password.change.update') }}" class="mawrid-auth-form">
        @csrf
        @method('PUT')
        <input type="email" name="username" value="{{ auth()->user()->email }}" autocomplete="username" hidden readonly>
        @foreach(['password' => __('site.new_password'), 'password_confirmation' => __('site.confirm_password')] as $field => $label)
            <label for="change-{{ $field }}">{{ $label }}</label>
            <div class="mawrid-auth-password">
                <input type="password" id="change-{{ $field }}" name="{{ $field }}" dir="ltr" minlength="8" autocomplete="new-password" required
                    @if($errors->has('password')) aria-invalid="true" aria-describedby="password-change-feedback" @endif>
                <button type="button" class="mawrid-auth-reveal" data-password-toggle aria-controls="change-{{ $field }}"
                    data-show-label="{{ __('site.show_password') }}" data-hide-label="{{ __('site.hide_password') }}" aria-label="{{ __('site.show_password') }}">
                    <x-icon name="eye" size="19"/>
                </button>
            </div>
        @endforeach
        <p>{{ __('site.use_8_characters_with_uppercase_lowercase_and_a_number') }}</p>

        <button type="submit" class="mawrid-auth-submit">
            {{ __('password-change.submit') }} <x-icon name="arrow" size="19"/>
        </button>
    </form>

    <form class="mawrid-auth-switch" method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-light">{{ __('password-change.sign_out') }}</button>
    </form>
</x-auth-workspace>
@endsection
