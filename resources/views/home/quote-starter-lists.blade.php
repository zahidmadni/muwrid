<section class="mawrid-quote-starters" aria-labelledby="quote-starters-heading" data-quote-starters hidden>
    <div class="mawrid-quote-starters-intro">
        <div>
            <h2 id="quote-starters-heading">{{ __('site.start_with_a_buying_list') }}</h2>
            <p>{{ __('site.add_a_starter_list_then_edit_the_items_and_quantities_in_your_quote') }}</p>
        </div>
        <a class="mawrid-sourcing-catalogue" href="{{ $buyUrl }}">
            <span>{{ __('site.browse_the_catalogue') }}</span>
            <x-icon name="arrow" size="17"/>
        </a>
    </div>
    <div class="mawrid-starter-grid">
        @foreach(['offices', 'warehouses', 'manufacturing'] as $sector)
            @php($guide = config('buying-guides.'.$sector))
            <article class="mawrid-starter-card">
                <div class="mawrid-starter-title">
                    <span><x-icon :name="$guide['icon']" size="20"/></span>
                    <h3>{{ $guide[$locale]['label'] }}</h3>
                </div>
                <ul>
                    @foreach($guide[$locale]['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
                <button type="button" data-starter-list="{{ implode("\n", $guide[$locale]['items']) }}"
                    aria-label="{{ __('site.add_list_buying_list', ['list' => $guide[$locale]['label']]) }}">
                    {{ __('site.add_to_quote') }} <x-icon name="plus" size="17"/>
                </button>
            </article>
        @endforeach
    </div>
</section>
