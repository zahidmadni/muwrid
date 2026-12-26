@php($banners = \App\Models\MarketplaceBanner::forMarketplace())

@if($banners)
    @push('scripts')
        @vite('resources/js/marketplace-hero.js')
    @endpush
    <div id="marketplace-hero" class="marketplace-hero"></div>
    <script type="application/json" id="marketplace-hero-config">{!! \Illuminate\Support\Js::encode([
        'banners' => $banners,
        'labels' => \Illuminate\Support\Arr::only(__('marketplace-banners'), ['carousel', 'show_banner', 'previous', 'next', 'pause', 'play']),
    ]) !!}</script>
@endif
