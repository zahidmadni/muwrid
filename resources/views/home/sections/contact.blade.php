@php
    $headingTag = $standalone ? 'h1' : 'h2';
    $locale = app()->getLocale();
    $address = $settings['address_'.$locale];
@endphp

<section class="mawrid-contact-band" id="contact" aria-labelledby="contact-heading">
    <div class="mawrid-shell mawrid-section">
        <div class="mawrid-contact">
            <div class="mawrid-contact-sidebar">
                <{{ $headingTag }} id="contact-heading">{{ __('site.contact_us') }}</{{ $headingTag }}>
                <p>{{ __('site.talk_to_mawrid_about_supplies_quotations_or_a_procurement_demo') }}</p>
                @php($inquiryIcons = ['contact' => 'help', 'quote' => 'file', 'demo' => 'grid', 'supplier' => 'building'])
                <nav class="mawrid-inquiry-types" data-inquiry-nav @if(!$standalone) data-home-inquiry @endif aria-label="{{ __('site.inquiry_type') }}">
                    @foreach(App\Services\HomepageContent::INQUIRIES as $type => $label)
                        @php($inquiryQuery = $type === 'quote' && $quoteCategories ? ['categories' => array_keys($quoteCategories)] : [])
                        <a href="{{ route(App\Services\HomepageContent::INQUIRY_ROUTES[$type], $inquiryQuery) }}" data-inquiry-choice="{{ $type }}" aria-controls="mawrid-inquiry-slot" @if($inquiry === $type) aria-current="true" @endif>
                            <x-icon :name="$inquiryIcons[$type]" size="19"/>
                            {{ $type === 'contact' ? __('site.general_inquiry') : __($label) }}
                        </a>
                    @endforeach
                </nav>
                @include('home.contact-links')
                @if($settings['map_url'])
                    @if(str_starts_with($settings['map_url'], 'https://www.google.com/maps/embed?'))
                        <iframe class="mawrid-map" title="{{ __('site.google_maps_location') }}" src="{{ $settings['map_url'] }}" loading="lazy" referrerpolicy="no-referrer"></iframe>
                    @else
                        <p><a href="{{ $settings['map_url'] }}" rel="noopener noreferrer">{{ __('site.view_on_google_maps') }}</a></p>
                    @endif
                @endif
            </div>
            <div class="mawrid-inquiry" id="mawrid-inquiry-slot">
                @include('home.inquiry-panel', ['panelType' => $inquiry, 'isActive' => true])
            </div>
            @foreach(App\Services\HomepageContent::INQUIRIES as $type => $label)
                @continue($type === $inquiry)
                <template data-inquiry-template="{{ $type }}">
                    @include('home.inquiry-panel', ['panelType' => $type, 'isActive' => false])
                </template>
            @endforeach
        </div>
    </div>
</section>
