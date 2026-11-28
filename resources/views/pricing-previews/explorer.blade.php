<section class="mawrid-shell lp-shell lp-explore-main" aria-labelledby="explorer-heading">
    <header class="lp-explore-intro">
        <h1 id="explorer-heading">{{ __('pricing_preview.explorer_headline') }}</h1>
        <p>{{ __('Both plans include the same workspace features.') }}</p>
    </header>
    <div class="lp-explore-grid" id="explore-plans">
        <div class="lp-explore-controls">
            <nav aria-labelledby="explore-goal">
                <h2 id="explore-goal" tabindex="-1">{{ __('pricing_preview.choose_goal') }}</h2>
                @foreach($groups as $key => $group)
                    <a href="{{ $previewUrl('explorer', ['goal' => $key, 'plan' => $plan]) }}#explore-result" @if($key === $goal) aria-current="true" @endif>
                        {{ __($group['name']) }}
                        <x-icon name="chevron" size="17"/>
                    </a>
                @endforeach
            </nav>
            <nav aria-labelledby="explore-choice">
                <h2 id="explore-choice">{{ __('pricing_preview.choose_plan') }}</h2>
                @foreach($plans as $key => $offer)
                    <a href="{{ $previewUrl('explorer', ['goal' => $goal, 'plan' => $key]) }}#explore-result" @if($key === $plan) aria-current="true" @endif>
                        {{ __($offer['name']) }}
                        <span>{{ __('SAR') }} <bdi>{{ number_format($offer['price']) }}</bdi> {{ __('/ month') }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
        <section class="lp-explore-result" aria-labelledby="explore-result">
            <header>
                <h2 id="explore-result" tabindex="-1">{{ __($plans[$plan]['name']) }}</h2>
                @include('pricing-previews.billing', ['billingAnchor' => 'explore-result'])
            </header>
            <a class="lp-change-selection" href="#explore-goal">{{ __('pricing_preview.change_selection') }}</a>
            @include('pricing-previews.amount', ['offer' => $plans[$plan]])
            @if($goal !== null)
                <div class="lp-explore-features">
                    <h3>{{ __($groups[$goal]['name']) }}</h3>
                    <p>{{ __('Included in both plans') }}</p>
                    <ul>
                        @foreach($groups[$goal]['features'] as $feature)
                            <li>{{ __($feature) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @include('pricing-previews.terms')
            @include('pricing-previews.action')
            <p class="lp-selection-note">{{ __('pricing_preview.selection_note') }}</p>
        </section>
    </div>
</section>
