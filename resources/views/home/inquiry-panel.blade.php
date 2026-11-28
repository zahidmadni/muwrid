<div data-inquiry-panel="{{ $panelType }}">
    <h3 tabindex="-1">{{ $panelType === 'contact' ? __('Send us a message') : __(App\Services\HomepageContent::INQUIRIES[$panelType]) }}</h3>
    @include('home.inquiry-form', ['inquiry' => $panelType])
</div>
