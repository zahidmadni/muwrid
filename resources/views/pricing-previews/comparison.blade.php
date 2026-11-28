<section class="mawrid-shell lp-shell lp-compare-main">
    <header class="lp-compare-intro">
        <div>
            <h1>{{ __('pricing_preview.comparison_headline') }}</h1>
            <p>{{ __('Both plans include the same workspace features. The listed monthly price is the difference.') }}</p>
        </div>
        @include('pricing-previews.billing', ['billingAnchor' => 'compare-plans'])
    </header>
    <div class="lp-comparison-frame" id="compare-plans">
        <table class="lp-comparison-table">
            <caption class="lp-visually-hidden">{{ __('pricing_preview.comparison_caption') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('Plans') }}</th>
                    @foreach($plans as $offer)
                        <th scope="col" @class(['lp-lowest' => $loop->first])>
                            <span class="lp-table-plan">{{ __($offer['name']) }}</span>
                            @include('pricing-previews.amount')
                            @if($loop->first)<small class="lp-table-lowest">{{ __('Lowest price') }}</small>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            @foreach($groups as $group)
                <tbody>
                    <tr class="lp-table-category">
                        <th scope="rowgroup" colspan="{{ $plans->count() + 1 }}">{{ __($group['name']) }}</th>
                    </tr>
                    @foreach($group['features'] as $feature)
                        <tr>
                            <th scope="row">{{ __($feature) }}</th>
                            @foreach($plans as $offer)
                                <td @class(['lp-lowest' => $loop->first])>
                                    <span aria-hidden="true">✓</span>
                                    <span class="lp-visually-hidden">{{ __('pricing_preview.shared_feature') }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
        <div class="lp-compare-footer">
            @include('pricing-previews.terms')
            @include('pricing-previews.action')
        </div>
    </div>
</section>
