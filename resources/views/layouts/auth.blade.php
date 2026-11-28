<!DOCTYPE html><html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, follow"><title>@yield('title') {{ __('· Mawrid') }}</title><link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml"><x-site-styles/>
@hasSection('auth-shell')
    <link rel="stylesheet" href="{{ asset('css/auth-workspace.css') }}?v={{ filemtime(public_path('css/auth-workspace.css')) }}">
@endif
<script src="{{ asset('js/app.js') }}" defer></script></head>
<body class="@yield('auth-body-class', 'auth-body')">
@hasSection('auth-shell')
    @yield('auth-shell')
@else
<div class="auth-story"><x-logo/><div class="auth-story-content"><span class="eyebrow light">{{ __('LESS ADMIN. MORE AMBITION.') }}</span><h1>{{ __('Good business') }}<br>{{ __('starts with') }}<br><em>{{ __('smarter buying.') }}</em></h1><p>{{ __('Your supplies, your people, and your spend.') }}<br>{{ __('Finally, all in one place.') }}</p><div class="auth-preview"><div class="flex-between"><span class="mini-label">{{ __('YOUR BUSINESS, IN FOCUS') }}</span><span class="status-dot"></span></div><div class="preview-number">{{ __('One workspace.') }}<br><span>{{ __('Endless possibilities.') }}</span></div><div class="preview-bars">@foreach([35,58,43,78,62,93,76,100] as $height)<i style="--bar:{{ $height }}%"></i>@endforeach</div><div class="preview-caption"><x-icon name="shield" size="16"/> {{ __('Your team. Your rules. Your control.') }}</div></div></div><div class="auth-story-footer">{{ __('Built for the way your business works.') }}<span>{{ __('© :value1 Mawrid', ['value1' => date('Y')]) }}</span></div></div><main class="auth-form-side"><div class="auth-top"><x-language-switcher/><a href="{{ route('home') }}" class="text-link">{{ __('← Back to home') }}</a><span>{{ __('Secure business workspace') }} <x-icon name="lock" size="14"/></span></div><div class="auth-form-wrap"><div class="auth-logo"><x-logo/></div><x-flash/>@yield('content')</div><div class="auth-bottom"><x-icon name="shield" size="15"/> {{ __('Protected access. A better buying experience.') }}</div></main>
@endif
<x-whatsapp/>
</body></html>
