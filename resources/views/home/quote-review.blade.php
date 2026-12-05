<dialog class="mawrid-quote-review" data-quote-review
    @if(old('quote_source') === 'catalogue' && $errors->any()) data-reopen @endif
    aria-labelledby="quote-review-heading">
    <div class="mawrid-review-heading">
        <h2 id="quote-review-heading">{{ __('site.review_your_quote') }}</h2>
        <button type="button" class="mawrid-review-close" data-close-quote aria-label="{{ __('site.close') }}">
            <x-icon name="close" size="20"/>
        </button>
    </div>
    @if(old('quote_source') === 'catalogue' && $errors->any())
        <x-flash/>
    @endif
    <div class="mawrid-review-summary">
        <ul data-review-categories></ul>
    </div>
    <fieldset class="mawrid-review-details" data-review-fields disabled>
        <legend>{{ __('site.contact_details') }}</legend>
        <label class="mawrid-review-items">{{ __('site.message_or_requirements') }}
            <textarea name="message" rows="4" maxlength="4000" required>{{ old('message') }}</textarea>
        </label>
        <label>{{ __('site.company_name') }}<input name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160" required></label>
        <label>{{ __('site.contact_person') }}<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required></label>
        <label>{{ __('site.email_address') }}<input name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="email" maxlength="255" required></label>
        <label>{{ __('site.mobile_number') }}<input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" required></label>
    </fieldset>
    <div class="mawrid-review-actions">
        <button class="mawrid-button outline" type="button" data-close-quote>{{ __('site.edit_your_quote') }}</button>
        <button class="mawrid-button" type="submit" formaction="{{ route('home.inquiries', 'quote') }}"
            name="quote_source" value="catalogue" data-send-quote>{{ __('site.send_quote_request') }}</button>
    </div>
</dialog>
