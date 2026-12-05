<!DOCTYPE html><html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, follow"><title>@yield('title') {{ __('site.mawrid') }}</title><link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}" type="image/svg+xml"><x-site-styles/>
@hasSection('auth-shell')
    <link rel="stylesheet" href="{{ asset('css/auth-workspace.css') }}?v={{ filemtime(public_path('css/auth-workspace.css')) }}">
@endif
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('styles')
@stack('scripts')
</head>
<body class="@yield('auth-body-class', 'auth-body')">
@hasSection('auth-shell')
    @yield('auth-shell')
@else
<div class="auth-story"><x-logo/><div class="auth-story-content"><span class="eyebrow light">{{ __('site.less_admin_more_ambition') }}</span><h1>{{ __('site.good_business') }}<br>{{ __('site.starts_with') }}<br><em>{{ __('site.smarter_buying') }}</em></h1><p>{{ __('site.your_supplies_your_people_and_your_spend') }}<br>{{ __('site.finally_all_in_one_place') }}</p><div class="auth-preview"><div class="flex-between"><span class="mini-label">{{ __('site.your_business_in_focus') }}</span><span class="status-dot"></span></div><div class="preview-number">{{ __('site.one_workspace') }}<br><span>{{ __('site.endless_possibilities') }}</span></div><div class="preview-bars">@foreach([35,58,43,78,62,93,76,100] as $height)<i style="--bar:{{ $height }}%"></i>@endforeach</div><div class="preview-caption"><x-icon name="shield" size="16"/> {{ __('site.your_team_your_rules_your_control') }}</div></div></div><div class="auth-story-footer">{{ __('site.built_for_the_way_your_business_works') }}<span>{{ __('site.value1_mawrid', ['value1' => date('Y')]) }}</span></div></div><main class="auth-form-side"><div class="auth-top"><x-language-switcher/><a href="{{ route('home') }}" class="text-link">{{ __('site.back_to_home_054e10d') }}</a><span>{{ __('site.secure_business_workspace') }} <x-icon name="lock" size="14"/></span></div><div class="auth-form-wrap"><div class="auth-logo"><x-logo/></div><x-flash/>@yield('content')</div><div class="auth-bottom"><x-icon name="shield" size="15"/> {{ __('site.protected_access_a_better_buying_experience') }}</div></main>
@endif
<x-whatsapp/>
</body></html>
