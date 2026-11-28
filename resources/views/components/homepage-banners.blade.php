@props(['banners', 'buyUrl', 'buyLabel', 'slidesId' => 'mawrid-slides'])

@php
    $locale = app()->getLocale();
@endphp

<section class="mawrid-hero" data-carousel aria-label="{{ __('Mawrid procurement') }}">
    <div class="mawrid-hero-inner">
        <div class="mawrid-slides" id="{{ $slidesId }}">
            @forelse($banners as $index => $banner)
                @php
                    $bannerText = $banner['text_'.$locale] ?? '';
                    $bannerButton = $banner['button_'.$locale] ?? '';
                    $bannerLink = $banner['link'] ?? '';
                    $sectionRoutes = ['#categories', '#features', '#how-it-works', '#faq', '#contact', '#pricing'];
                    if (in_array($bannerLink, $sectionRoutes, true)) {
                        $bannerLink = route(substr($bannerLink, 1));
                    }
                    $showBannerButton = $bannerLink !== '' && $bannerLink !== route('categories') && $bannerButton !== '';
                @endphp
                <article class="mawrid-slide" data-slide @if($index > 0) hidden @endif>
                    <div class="mawrid-hero-copy">
                        @if($banner['title_'.$locale] !== __('Saudi Made with Pride'))
                            <span class="mawrid-slogan">{{ __('Saudi Made with Pride') }}</span>
                        @endif
                        @if($index === 0)
                            <h1>{{ $banner['title_'.$locale] }}</h1>
                        @else
                            <h2>{{ $banner['title_'.$locale] }}</h2>
                        @endif
                        @if($bannerText !== '')
                            <p>{{ $bannerText }}</p>
                        @endif
                        <div class="mawrid-actions">
                            <a href="{{ route('request-quote') }}" class="mawrid-button">{{ __('Get a bulk quote') }}</a>
                            @if($showBannerButton)
                                <a href="{{ auth()->check() && $bannerLink === '/register' ? $buyUrl : $bannerLink }}" class="mawrid-button outline">{{ auth()->check() && $bannerLink === '/register' ? $buyLabel : $bannerButton }}</a>
                            @else
                                <a href="{{ route('categories') }}" class="mawrid-button outline">{{ __('Browse categories') }}</a>
                            @endif
                        </div>
                    </div>
                    <picture @class(['mawrid-hero-art' => $index === 0 && empty($banner['desktop_image']), 'has-mobile-art' => !empty($banner['mobile_image'])])>
                        @if(!empty($banner['mobile_image']))
                            <source media="(max-width: 720px)" srcset="{{ asset('storage/'.$banner['mobile_image']) }}">
                        @endif
                        <img src="{{ !empty($banner['desktop_image']) ? asset('storage/'.$banner['desktop_image']) : asset($index === 0 ? 'images/mawrid-hero-supplies.jpg' : 'images/mawrid-warehouse.jpg') }}" alt="" width="{{ $index === 0 ? 1920 : 1440 }}" height="960" @if($index > 0) loading="lazy" @else fetchpriority="high" @endif>
                    </picture>
                </article>
            @empty
                <div class="mawrid-slide">
                    <div class="mawrid-hero-copy">
                        <h1>{{ __('Saudi Made with Pride') }}</h1>
                        <p>{{ __('Mawrid is a Saudi B2B marketplace for warehouse, office, packaging, and operational supplies.') }}</p>
                        <div class="mawrid-actions">
                            <a href="{{ route('request-quote') }}" class="mawrid-button">{{ __('Get a bulk quote') }}</a>
                            <a class="mawrid-button outline" href="{{ $buyUrl }}">{{ $buyLabel }}</a>
                        </div>
                    </div>
                    <picture><img src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" width="1440" height="960" fetchpriority="high"></picture>
                </div>
            @endforelse
        </div>
        @if(count($banners) > 1)
            <div data-banner-carousel
                data-slides-id="{{ $slidesId }}"
                data-slide-labels="{{ Illuminate\Support\Js::encode(array_map(fn ($index) => __('Show banner :number', ['number' => $index + 1]), array_keys($banners))) }}"
                data-pause-label="{{ __('Pause banners') }}"
                data-play-label="{{ __('Play banners') }}"></div>
        @endif
    </div>
</section>

