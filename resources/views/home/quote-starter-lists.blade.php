<section class="mawrid-quote-starters" aria-labelledby="quote-starters-heading" data-quote-starters hidden>
    <div class="mawrid-quote-starters-intro">
        <div>
            <h2 id="quote-starters-heading">{{ __('Start with a buying list') }}</h2>
            <p>{{ __('Add a starter list, then edit the items and quantities in your quote.') }}</p>
        </div>
        <a class="mawrid-sourcing-catalogue" href="{{ $buyUrl }}">
            <span>{{ __('Browse the catalogue') }}</span>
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
                    aria-label="{{ __('Add :list buying list', ['list' => $guide[$locale]['label']]) }}">
                    {{ __('Add to quote') }} <x-icon name="plus" size="17"/>
                </button>
            </article>
        @endforeach
    </div>
</section>
