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
                <{{ $headingTag }} id="industries-heading">{{ $industryHeading ?? __('site.buying_guides_by_industry') }}</{{ $headingTag }}>
                <p>{{ __('site.start_with_a_sample_list_for_your_business_then_edit_it_to_request_prices_for_what_you_need') }}</p>
            </div>
            @if($standalone && isset($industry))
                <x-industry-contact-link :industry="$industry"/>
            @elseif(!$standalone)
                <a class="mawrid-button outline" href="{{ route('industries') }}">{{ __('site.view_buying_guides') }}</a>
            @endif
        </div>
        <div @if(!$industryHeading) data-buying-guides @endif>
            <div class="mawrid-industry-switch" data-guide-tabs aria-label="{{ __('site.industries') }}" hidden>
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
                        <h4>{{ __('site.sample_buying_list') }}</h4>
                        <ul>
                            @foreach($copy['items'] as $item)
                                <li><x-icon name="check" size="15"/> {{ $item }}</li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('home.quote-draft') }}">
                            @csrf
                            <input type="hidden" name="purchase_list" value="{{ implode("\n", $copy['items']) }}">
                            <button class="mawrid-button" type="submit">{{ __('site.customize_this_list') }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
