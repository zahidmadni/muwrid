<div class="lp-action">
    <a class="mawrid-button" href="{{ $actionUrl }}">{{ $actionLabel }}</a>
    @guest
        <p>{{ __('14 days free') }} · {{ __('No credit card required') }}</p>
    @endguest
</div>
