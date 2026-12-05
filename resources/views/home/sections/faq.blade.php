@php
    $headingTag = $standalone ? 'h1' : 'h2';
    $locale = app()->getLocale();
@endphp

<section class="mawrid-faq-band" id="faq" aria-labelledby="faq-heading">
    <div class="mawrid-shell mawrid-section mawrid-faq">
        <{{ $headingTag }} id="faq-heading">{{ __('site.frequently_asked_questions') }}</{{ $headingTag }}>
        <div class="mawrid-faq-list">
            @foreach($sections['faqs'] as $faq)
                @continue(!($faq['active'] ?? true))
                <details name="mawrid-faq">
                    <summary>
                        <span>{{ $faq['title_'.$locale] }}</span>
                        <span class="mawrid-faq-toggle" aria-hidden="true"></span>
                    </summary>
                    <p>{{ $faq['text_'.$locale] ?? '' }}</p>
                </details>
            @endforeach
        </div>
        <div class="mawrid-faq-help">
            <div><x-icon name="help" size="22"/><strong>{{ __('site.still_have_a_question') }}</strong></div>
            <a class="mawrid-button" href="{{ route('contact') }}">{{ __('site.contact_us') }}</a>
        </div>
    </div>
</section>
