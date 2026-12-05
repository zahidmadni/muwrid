<div data-inquiry-panel="{{ $panelType }}">
    <h3 tabindex="-1">{{ $panelType === 'contact' ? __('site.send_us_a_message') : __(App\Services\HomepageContent::INQUIRIES[$panelType]) }}</h3>
    @include('home.inquiry-form', ['inquiry' => $panelType])
</div>
