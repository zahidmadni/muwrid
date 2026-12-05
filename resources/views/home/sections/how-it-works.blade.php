@php
    $headingTag = $standalone ? 'h1' : 'h2';
    $locale = app()->getLocale();
    $buyUrl = auth()->check() ? route(auth()->user()->canAccessPlatform() ? 'dashboard' : 'marketplace') : route('register');
    $buyLabel = auth()->check() ? __('site.your_workspace') : __('site.start_buying');
@endphp

<section class="mawrid-shell mawrid-section mawrid-process" id="how-it-works">
    <div class="mawrid-process-intro">
        <{{ $headingTag }}>{{ __('site.how_it_works') }}</{{ $headingTag }}>
        <p>{{ __('site.from_your_first_order_to_scheduled_deliveries') }}</p>
        <a class="mawrid-button" href="{{ $buyUrl }}">{{ $buyLabel }}</a>
        <img src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" width="1440" height="960" loading="lazy">
    </div>
    <ol>
        @foreach($sections['steps'] as $step)
            <li><span aria-hidden="true">{{ $loop->iteration }}</span>{{ $step['title_'.$locale] }}</li>
        @endforeach
    </ol>
</section>
