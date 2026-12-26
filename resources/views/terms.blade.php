@extends('layouts.public')
@section('title', __($document.'.meta_title'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/terms.css') }}?v={{ filemtime(public_path('css/terms.css')) }}">
    <script src="{{ asset('js/terms.js') }}?v={{ filemtime(public_path('js/terms.js')) }}" defer></script>
@endpush

@section('content')
<main id="main" class="mawrid-terms">
    <header class="mawrid-terms-hero">
        <div class="mawrid-shell">
            <span class="mawrid-slogan">{{ __($document.'.brand') }}</span>
            <h1>{{ __($document.'.title') }}</h1>
            <p class="mawrid-terms-updated"><x-icon name="calendar" size="17"/> {{ __($document.'.updated') }}</p>
        </div>
    </header>
    <div class="mawrid-shell mawrid-terms-layout">
        <details class="mawrid-terms-contents" open>
            <summary><x-icon name="menu" size="18"/> {{ __($document.'.contents') }}</summary>
            <nav aria-label="{{ __($document.'.contents') }}">
                @foreach(__($document.'.sections') as $section)
                    <a href="#section-{{ $loop->iteration }}">{{ $section['heading'] }}</a>
                @endforeach
            </nav>
        </details>
        <div class="mawrid-terms-body">
            <div class="mawrid-terms-intro">
                @foreach(__($document.'.intro') as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            @foreach(__($document.'.sections') as $section)
                <section id="section-{{ $loop->iteration }}" aria-labelledby="section-{{ $loop->iteration }}-heading">
                    <h2 id="section-{{ $loop->iteration }}-heading">
                        <span class="mawrid-terms-number">{{ $loop->iteration }}</span>
                        {{ preg_replace('/^\d+\.\s*/', '', $section['heading']) }}
                    </h2>
                    @foreach($section['body'] as $block)
                        @if(is_string($block))
                            <p>{{ $block }}</p>
                        @elseif(isset($block['steps']))
                            <ol>
                                @foreach($block['steps'] as $item)<li>{{ $item }}</li>@endforeach
                            </ol>
                        @elseif(isset($block['details']))
                            <dl>
                                {{-- A detail with an empty value stays off the page until it is filled in. --}}
                                @foreach(array_filter($block['details']) as $label => $value)
                                    <div>
                                        <dt>{{ $label }}</dt>
                                        <dd>
                                            @if(filter_var($value, FILTER_VALIDATE_EMAIL))
                                                <a href="mailto:{{ $value }}"><bdi>{{ $value }}</bdi></a>
                                            @elseif(preg_match('/^\+\d+$/', $value))
                                                <a href="tel:{{ $value }}"><bdi dir="ltr">{{ $value }}</bdi></a>
                                            @else
                                                <bdi>{{ $value }}</bdi>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <ul>
                                @foreach($block['list'] as $item)<li>{{ $item }}</li>@endforeach
                            </ul>
                        @endif
                    @endforeach
                </section>
            @endforeach
            <div class="mawrid-terms-closing">
                <div>
                    @foreach(__($document.'.closing') as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
                <a class="mawrid-button" href="{{ route('contact') }}">{{ __('site.contact_us') }}</a>
            </div>
        </div>
    </div>
</main>
@endsection
