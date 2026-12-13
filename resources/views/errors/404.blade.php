@extends('errors.layout', ['code' => 404])

@section('title', __('seo.not_found'))
@section('headline')
    {!! __('errors.not_found_headline', ['highlight' => '<em>'.e(__('errors.not_found_highlight')).'</em>']) !!}
@endsection
@section('message', __('errors.not_found_hint'))
@section('icon')
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5v9l-9 5-9-5V8l9-5Z"/><path d="m3 8 9 5 9-5M12 13v9"/></svg>
@endsection

@section('details')
    <p class="error-path"><span>{{ __('errors.requested_path') }}</span><bdi dir="ltr">/{{ ltrim(request()->path(), '/') }}</bdi></p>
@endsection

@section('after')
    @php($locale = app()->getLocale())
    @php($links = collect(['pricing' => __('errors.link_pricing'), 'help' => __('errors.link_help')])
        ->map(fn ($label, $name) => ['label' => $label, 'url' => rescue(fn () => route($name, ['siteLocale' => $locale]), null, false)])
        ->filter(fn ($link) => $link['url']))
    @if($links->isNotEmpty())
        <nav class="error-links" aria-label="{{ __('errors.popular_pages') }}">
            <span>{{ __('errors.popular_pages') }}</span>
            @foreach($links as $link)
                <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endforeach
        </nav>
    @endif
@endsection
