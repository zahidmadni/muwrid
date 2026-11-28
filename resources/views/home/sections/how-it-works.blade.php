@php
    $headingTag = $standalone ? 'h1' : 'h2';
    $locale = app()->getLocale();
    $buyUrl = auth()->check() ? route(auth()->user()->canAccessPlatform() ? 'dashboard' : 'marketplace') : route('register');
    $buyLabel = auth()->check() ? __('Your workspace') : __('Start Buying');
@endphp

<section class="mawrid-shell mawrid-section mawrid-process" id="how-it-works">
    <div class="mawrid-process-intro">
        <{{ $headingTag }}>{{ __('How It Works') }}</{{ $headingTag }}>
        <p>{{ __('From your first order to scheduled deliveries.') }}</p>
        <a class="mawrid-button" href="{{ $buyUrl }}">{{ $buyLabel }}</a>
        <img src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" width="1440" height="960" loading="lazy">
    </div>
    <ol>
        @foreach($sections['steps'] as $step)
            <li><span aria-hidden="true">{{ $loop->iteration }}</span>{{ $step['title_'.$locale] }}</li>
        @endforeach
    </ol>
</section>
