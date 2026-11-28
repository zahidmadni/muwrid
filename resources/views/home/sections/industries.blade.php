@php
    $locale = app()->getLocale();
    $headingTag = $standalone ? 'h1' : 'h2';
    $guides ??= config('buying-guides');
    $industryHeading = count($guides) === 1 ? reset($guides)[$locale]['label'] : null;
@endphp
<section class="mawrid-industries-band" aria-labelledby="industries-heading">
    <div class="mawrid-shell mawrid-section">
        <div class="mawrid-section-heading">
            <div>
                <{{ $headingTag }} id="industries-heading">{{ $industryHeading ?? __('Buying guides by industry') }}</{{ $headingTag }}>
                <p>{{ __('Start with a sample list for your business, then edit it to request prices for what you need.') }}</p>
            </div>
            @if($standalone && isset($industry))
                <x-industry-contact-link :industry="$industry"/>
            @elseif(!$standalone)
                <a class="mawrid-button outline" href="{{ route('industries') }}">{{ __('View buying guides') }}</a>
            @endif
        </div>
        <div @if(!$industryHeading) data-buying-guides @endif>
            <div class="mawrid-industry-switch" data-guide-tabs aria-label="{{ __('Industries') }}" hidden>
                @foreach($guides as $sector => $guide)
                    <button type="button" id="industry-tab-{{ $sector }}" data-guide-tab aria-controls="industry-{{ $sector }}">
                        <x-icon :name="$guide['icon']" size="19"/>
                        {{ $guide[$locale]['label'] }}
                    </button>
                @endforeach
            </div>
            @foreach($guides as $sector => $guide)
                @php($copy = $guide[$locale])
                <article class="mawrid-industry-guide" id="industry-{{ $sector }}" data-guide-panel>
                    <div>
                        <h3>{{ $copy['title'] }}</h3>
                        <p>{{ $copy['description'] }}</p>
                    </div>
                    <div class="mawrid-industry-sample">
                        <h4>{{ __('Sample buying list') }}</h4>
                        <ul>
                            @foreach($copy['items'] as $item)
                                <li><x-icon name="check" size="15"/> {{ $item }}</li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('home.quote-draft') }}">
                            @csrf
                            <input type="hidden" name="purchase_list" value="{{ implode("\n", $copy['items']) }}">
                            <button class="mawrid-button" type="submit">{{ __('Customize this list') }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
