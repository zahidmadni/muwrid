<section class="lp-editorial">
    <div class="mawrid-shell lp-shell lp-editorial-grid">
        <header class="lp-editorial-intro">
            <h1>{{ __('pricing_preview.premium_headline') }}</h1>
            <p>{{ __('One subscription covers everyone in your workspace.') }}</p>
            @include('pricing-previews.action')
        </header>
        <section class="lp-ledger" aria-labelledby="premium-prices">
            <header class="lp-ledger-header">
                <div>
                    <h2 id="premium-prices">{{ __('Subscription prices') }}</h2>
                    <p>{{ __('Both plans include the same workspace features.') }}</p>
                </div>
                @include('pricing-previews.billing', ['billingAnchor' => 'premium-prices'])
            </header>
            @foreach($plans as $offer)
                <div class="lp-ledger-row">
                    <div>
                        <h3>{{ __($offer['name']) }}</h3>
                        @if($loop->first)<small>{{ __('Lowest price') }}</small>@endif
                    </div>
                    <div>@include('pricing-previews.amount')</div>
                </div>
            @endforeach
            @include('pricing-previews.terms')
        </section>
    </div>
</section>
<section class="mawrid-shell lp-shell lp-feature-editorial" aria-labelledby="premium-included">
    <h2 id="premium-included">{{ __('Included in both plans') }}</h2>
    <div>
        @foreach($groups as $group)
            <section>
                <h3>{{ __($group['name']) }}</h3>
                <ul>
                    @foreach($group['features'] as $feature)
                        <li>{{ __($feature) }}</li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</section>
