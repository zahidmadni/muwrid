{{--
    Shared shell for every error page (404, 403, 419, 429, 500, 503): the "lost bag" illustration design.
    Pages pass $code and fill sections: "title", "message", "icon", and optionally "headline" (HTML h1 content),
    "details", "actions", "after". Kept safe for 500/503: nothing here may throw if the session or DB is down.
--}}
@php
    $supported = config('localization.supported', ['en', 'ar']);
    $segments = request()->segments();
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $otherLocale = $isRtl ? 'en' : 'ar';
    $switchSegments = $segments;
    if (isset($switchSegments[0]) && in_array($switchSegments[0], $supported, true)) {
        $switchSegments[0] = $otherLocale;
    } else {
        array_unshift($switchSegments, $otherLocale);
    }
    $switchUrl = url(implode('/', $switchSegments));
    $user = rescue(fn () => auth()->user(), null, false);
    $homeUrl = rescue(fn () => route('home', ['siteLocale' => $locale]), url('/'), false);
    $dashboardUrl = $user ? rescue(fn () => route('dashboard', ['siteLocale' => $locale]), null, false) : null;
    $appName = config('app.name', 'Mawrid');
    $requestPath = '/'.ltrim(request()->path(), '/');
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#176b53">
    <title>@yield('title') · {{ $appName }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @if($isRtl)
        <link rel="stylesheet" href="{{ asset('css/rtl.css') }}?v={{ @filemtime(public_path('css/rtl.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/error-pages.css') }}?v={{ @filemtime(public_path('css/error-pages.css')) }}">
</head>
<body class="error-page">
    <header class="error-top">
        <a href="{{ $homeUrl }}" class="brand error-brand">
            <img src="{{ asset('logo2.webp') }}" alt="{{ $appName }}" width="144" height="48">
        </a>
        <a class="error-lang" href="{{ $switchUrl }}" lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3Z"/></svg>
            <span>{{ $otherLocale === 'ar' ? 'العربية' : 'English' }}</span>
        </a>
    </header>

    <main class="error-main">
        <section class="error-copy" aria-labelledby="error-title">
            <span class="error-pill"><i></i>{{ __('errors.error_code', ['code' => $code]) }}</span>
            <h1 id="error-title">
                @hasSection('headline')
                    @yield('headline')
                @else
                    @yield('title')
                @endif
            </h1>
            <p class="error-message">@yield('message')</p>

            @yield('details')

            <div class="error-actions">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a class="btn error-btn error-btn-primary" href="{{ $homeUrl }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
                        {{ __('errors.go_home') }}
                    </a>
                    @if($dashboardUrl)
                        <a class="btn error-btn error-btn-outline" href="{{ $dashboardUrl }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
                            {{ __('errors.dashboard') }}
                        </a>
                    @endif
                @endif
                <button type="button" class="btn error-btn error-btn-outline" data-error-back data-fallback="{{ $homeUrl }}">
                    <svg class="error-flip" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4m6-6-6 6 6 6"/></svg>
                    {{ __('errors.back') }}
                </button>
            </div>

            @yield('after')
        </section>

        <div class="error-scene" aria-hidden="true">
            <svg class="error-art" viewBox="0 0 600 560">
                <defs>
                    <linearGradient id="errBag" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#2a8a69"/><stop offset="1" stop-color="#0f4a39"/></linearGradient>
                    <linearGradient id="errGold" x1="0" x2="1"><stop offset="0" stop-color="#f3d27a"/><stop offset="1" stop-color="#c8922a"/></linearGradient>
                    <radialGradient id="errGlow"><stop offset="0" stop-color="#cfe8d7"/><stop offset="1" stop-color="#cfe8d7" stop-opacity="0"/></radialGradient>
                </defs>
                <circle cx="300" cy="280" r="250" fill="url(#errGlow)"/>
                <path class="error-route" d="M40 470 C 160 420, 230 500, 330 450 S 520 430, 580 470" stroke="#bcd8c5" stroke-width="3" stroke-dasharray="2 12" stroke-linecap="round" fill="none"/>
                <ellipse cx="300" cy="478" rx="170" ry="20" fill="#14372b" opacity=".12"/>
                <g class="error-bag">
                    <g transform="translate(300 300) rotate(-8)">
                        <path d="M-60 -140 C -60 -205, 60 -205, 60 -140" fill="none" stroke="#0f4a39" stroke-width="16" stroke-linecap="round"/>
                        <rect x="-140" y="-140" width="280" height="300" rx="34" fill="url(#errBag)"/>
                        <rect x="-140" y="-140" width="280" height="60" rx="30" fill="#fff" opacity=".08"/>
                        <ellipse cx="0" cy="20" rx="175" ry="52" fill="none" stroke="url(#errGold)" stroke-width="16" transform="rotate(-14)"/>
                        <text x="0" y="55" text-anchor="middle" font-family="Inter, sans-serif" font-weight="800" font-size="104" fill="#fff" letter-spacing="-5" direction="ltr">{{ $code }}</text>
                    </g>
                </g>
                <g class="error-lens"><g transform="translate(470 150) rotate(18)"><circle r="44" fill="#fff" stroke="#14372b" stroke-width="10"/><circle r="30" fill="#eaf3eb"/><path d="M-12 -12 L12 12 M12 -12 L-12 12" stroke="#176b53" stroke-width="7" stroke-linecap="round"/><rect x="34" y="-9" width="70" height="18" rx="9" fill="#14372b"/></g></g>
                <g class="error-sparks" fill="#d9a93b"><path d="M110 140 l6 16 16 6 -16 6 -6 16 -6 -16 -16 -6 16 -6z"/><path d="M520 330 l4 10 10 4 -10 4 -4 10 -4 -10 -10 -4 10 -4z"/></g>
                <g transform="translate(95 330) rotate(-12)"><rect x="-38" y="-30" width="76" height="60" rx="8" fill="#f6e4b4"/><path d="M-38 -12 h76 M0 -30 v60" stroke="#d5b061" stroke-width="5"/></g>
                <circle cx="150" cy="235" r="6" fill="#9fcfb3"/><circle cx="455" cy="410" r="8" fill="#9fcfb3"/>
            </svg>
            <div class="error-chip error-chip-a">
                <i>@yield('icon')</i>
                <span><strong>{{ __('errors.error_code', ['code' => $code]) }}</strong><small><bdi dir="ltr">#MWR-{{ $code }}</bdi></small></span>
            </div>
            <div class="error-chip error-chip-b">
                <i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h8l10 10a2 2 0 0 1 0 3l-5 5a2 2 0 0 1-3 0L3 11V3Z"/><circle cx="7.5" cy="7.5" r="1"/></svg></i>
                <span><strong>@yield('title')</strong><small><bdi dir="ltr">{{ \Illuminate\Support\Str::limit($requestPath, 28) }}</bdi></small></span>
            </div>
        </div>
    </main>

    <footer class="error-foot">
        <span>&copy; {{ date('Y') }} {{ $appName }}</span>
        @if($user)
            <span>{{ __('errors.signed_in_as', ['name' => $user->name]) }}</span>
        @endif
    </footer>

    <script>
        document.querySelectorAll('[data-error-back]').forEach(function (button) {
            button.addEventListener('click', function () {
                var sameSite = document.referrer && document.referrer.indexOf(location.origin) === 0;
                if (sameSite && history.length > 1) { history.back(); } else { location.href = button.dataset.fallback; }
            });
        });
    </script>
</body>
</html>
