@extends('layouts.auth')
@section('title', __('buyer-verification.title'))
@section('auth-body-class', 'mawrid-auth-page buyer-verification-page')

@push('scripts')
    @vite('resources/js/buyer-verification.js')
@endpush

@section('auth-shell')
<div class="buyer-verification-shell">
    <main class="buyer-verification-main" id="main">
        <div class="buyer-verification-card">
            <div class="mawrid-auth-panel-top">
                <x-logo/>
                <x-language-switcher/>
            </div>

            <ol class="buyer-verification-progress" aria-label="{{ __('buyer-verification.progress') }}">
                <li class="is-complete"><span aria-hidden="true"><x-icon name="check" size="14"/></span>{{ __('buyer-verification.account_step') }}</li>
                <li aria-current="step"><span aria-hidden="true">2</span>{{ __('buyer-verification.verify_step') }}</li>
                <li><span aria-hidden="true">3</span>{{ __('buyer-verification.ready_step') }}</li>
            </ol>

            <div class="buyer-verification-heading">
                <span class="buyer-verification-icon"><x-icon name="mail" size="24"/></span>
                <div>
                    <p class="buyer-verification-step">{{ __('buyer-verification.step') }}</p>
                    <h1>{{ __('buyer-verification.title') }}</h1>
                </div>
            </div>
            <p class="buyer-verification-email">{{ __('buyer-verification.intro') }} <bdi>{{ $email }}</bdi></p>

            <div id="buyer-verification">
                <noscript>
                    <x-flash/>
                    <form class="mawrid-auth-form" method="POST" action="{{ route('buyer.verification.verify') }}">
                        @csrf
                        <label>{{ __('buyer-verification.code') }}<input name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" dir="ltr"></label>
                        <button type="submit" class="mawrid-auth-submit">{{ __('buyer-verification.continue') }}</button>
                    </form>
                    <form method="POST" action="{{ route('buyer.verification.resend') }}">
                        @csrf
                        <button type="submit" class="btn btn-light">{{ __('buyer-verification.resend') }}</button>
                    </form>
                    @if(app()->environment('local') && isset($verification['localCode']))
                        <p>{{ __('buyer-verification.local') }} <bdi>{{ $verification['localCode'] }}</bdi></p>
                    @endif
                </noscript>
            </div>
            <form class="buyer-verification-exit" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><x-icon name="logout" size="15"/> {{ __('buyer-verification.sign_out') }}</button>
            </form>
        </div>
    </main>
    <aside class="buyer-verification-art" aria-hidden="true">
        <img src="{{ asset('images/mawrid-registration-riyadh.webp') }}" width="1672" height="941" alt="" decoding="async">
    </aside>
</div>
<script id="buyer-verification-config" type="application/json">{!! \Illuminate\Support\Js::encode([
    'state' => $verification,
    'locale' => app()->getLocale(),
    'labels' => __('buyer-verification'),
    'csrf' => csrf_token(),
    'verify' => route('buyer.verification.verify'),
    'resend' => route('buyer.verification.resend'),
    'message' => session('error') ?: ($errors->first() ?: null),
]) !!}</script>
@endsection
