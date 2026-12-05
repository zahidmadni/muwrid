@extends('layouts.public')
@section('title', __('site.help_support').' '.__('site.mawrid'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/help.css') }}?v={{ filemtime(public_path('css/help.css')) }}">
    @if(Vite::isRunningHot() || Vite::manifestHash())
        @vite('resources/js/help.js')
    @endif
@endpush

@section('content')
    <div id="help-app">
        <main id="main" class="mawrid-support-page">
            <section class="mawrid-support-hero" aria-labelledby="help-heading">
                <div class="mawrid-shell mawrid-support-hero-inner">
                    <h1 id="help-heading">{{ $help['heading_'.$locale] }}</h1>
                    <p>{{ $help['intro_'.$locale] }}</p>
                    <form class="mawrid-support-search" action="{{ route('help') }}#help-results" method="GET" role="search" aria-label="{{ __('site.search_help') }}">
                        <label for="help-search">{{ __('site.search_help') }}</label>
                        <div class="mawrid-support-search-field">
                            <x-icon name="search" size="21"/>
                            <input id="help-search" name="q" type="search" value="{{ $query }}" maxlength="100" placeholder="{{ __('site.try_delivery_quotes_or_orders') }}" enterkeyhint="search">
                            <button type="submit">{{ __('site.search') }}</button>
                        </div>
                    </form>
                </div>
                <img class="mawrid-support-hero-image" src="{{ $vuePage['image'] }}" alt="" decoding="async" fetchpriority="high">
            </section>
            <div class="mawrid-shell mawrid-support-body" id="help-results">
                @if($query !== '')
                    <div class="mawrid-support-results"><h2>{{ __('site.results_for_query', ['query' => $query]) }}</h2><a href="{{ route('help') }}#help-results">{{ __('site.clear_search') }}</a></div>
                @endif
                <div class="mawrid-support-directory">
                    <aside class="mawrid-support-sidebar">
                        @if($faqs->isNotEmpty())
                            <nav class="mawrid-support-topics" aria-labelledby="help-topics-heading">
                                <h2 id="help-topics-heading" class="mawrid-support-topics-heading"><span class="mawrid-support-topics-mark"><x-icon name="grid" size="17"/></span>{{ __('site.help_topics') }}</h2>
                                <ul role="list">
                                    @foreach($topics as $id => $topic)
                                        @if($faqs->has($id))<li><a href="#help-{{ $id }}">{{ $topic['label'] }} <x-icon name="chevron" size="15"/></a></li>@endif
                                    @endforeach
                                </ul>
                            </nav>
                        @endif
                        <section class="mawrid-support-contact" aria-labelledby="help-contact-heading">
                            <h2 id="help-contact-heading">{{ __('site.still_have_a_question') }}</h2>
                            <div class="mawrid-support-contact-options">
                                <a class="mawrid-button" href="{{ route('contact') }}">{{ __('site.contact_us') }} <x-icon name="arrow" size="16"/></a>
                                @if($settings['whatsapp'])<a href="https://wa.me/{{ $settings['whatsapp'] }}">{{ __('site.chat_on_whatsapp') }}</a>@endif
                                @if($settings['email'])<a href="mailto:{{ $settings['email'] }}">{{ __('site.email_support') }}</a>@endif
                            </div>
                        </section>
                    </aside>
                    <div class="mawrid-support-articles">
                        @foreach($topics as $id => $topic)
                            @continue(!$faqs->has($id))
                            <section class="mawrid-support-topic" id="help-{{ $id }}" aria-labelledby="help-{{ $id }}-heading">
                                <h2 id="help-{{ $id }}-heading">{{ $topic['label'] }}</h2>
                                <div class="mawrid-support-answers">
                                    @foreach($faqs->get($id) as $faq)
                                        <details><summary><span>{{ $faq['title_'.$locale] }}</span><span class="mawrid-faq-toggle" aria-hidden="true"></span></summary><p>{{ $faq['text_'.$locale] ?? '' }}</p></details>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                        @if($faqs->isEmpty() && $query !== '')<p class="mawrid-support-empty">{{ __('site.no_matching_answers_try_another_search_or_contact_us') }}</p>@endif
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script id="help-page-data" type="application/json">@json($vuePage, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
@endsection
