<section class="buyer-onboarding-welcome panel panel-body" aria-labelledby="buyer-onboarding-title">
    <div class="buyer-onboarding-copy">
        <span class="buyer-onboarding-mark"><x-icon name="check" size="21"/></span>
        <div>
            <h2 id="buyer-onboarding-title">{{ __('buyer-verification.welcome', ['name' => explode(' ', auth()->user()->name)[0]]) }}</h2>
            <p>{{ __('buyer-verification.welcome_body', ['company' => auth()->user()->company->name]) }}</p>
        </div>
    </div>
    @if(session('buyer_registration_welcome.resumeQuote'))
        <a class="btn btn-primary" href="{{ route('categories', ['resume' => 'quote']) }}#quote-brief">{{ __('buyer-verification.quote') }}</a>
    @else
        @can('browse marketplace')
            <a class="btn btn-primary" href="{{ route('marketplace') }}">{{ __('dashboard.explore_the_marketplace') }} <x-icon name="arrow" size="17"/></a>
        @endcan
    @endif
</section>
