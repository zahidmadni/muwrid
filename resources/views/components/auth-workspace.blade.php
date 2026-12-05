@props([
    'heading', 'description', 'feedbackId',
    'wide' => false,
    'image' => 'images/mawrid-sourcing-editorial.jpg',
    'imageWidth' => 1600,
    'imageHeight' => 900,
])

<div class="mawrid-auth-shell">
    <main class="mawrid-auth-workspace" id="main">
        <div class="mawrid-auth-content" @if($wide) data-wide @endif>
            <div class="mawrid-auth-content-inner">
                <div class="mawrid-auth-panel-top">
                    <x-logo/>
                    <x-language-switcher/>
                </div>
                <header class="mawrid-auth-intro">
                    <h1>{{ $heading }}</h1>
                    <p>{{ $description }}</p>
                </header>

                @if($errors->any() || session('success') || session('error'))
                    <div id="{{ $feedbackId }}"><x-flash/></div>
                @endif

                {{ $slot }}
            </div>
            <a href="{{ route('home') }}" class="mawrid-auth-home">
                <span aria-hidden="true">{{ app()->isLocale('ar') ? '→' : '←' }}</span> {{ __('site.back_to_home') }}
            </a>
        </div>
    </main>

    <img class="mawrid-auth-image" src="{{ asset($image) }}"
        width="{{ $imageWidth }}" height="{{ $imageHeight }}" alt="" decoding="async" fetchpriority="high">
</div>
