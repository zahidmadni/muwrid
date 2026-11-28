<nav class="lp-billing" aria-label="{{ __('Price display') }}">
    <a href="{{ $previewUrl($concept, $explorerSelection + ['billing' => null]) }}#{{ $billingAnchor }}" @if(!$yearly) aria-current="true" @endif>{{ __('Monthly') }}</a>
    <a href="{{ $previewUrl($concept, $explorerSelection + ['billing' => 'yearly']) }}#{{ $billingAnchor }}" @if($yearly) aria-current="true" @endif>{{ __('Yearly estimate') }}</a>
</nav>
