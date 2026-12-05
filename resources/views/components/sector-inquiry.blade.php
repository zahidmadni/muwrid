@props(['industry', 'industryLabel', 'operations', 'selectedOperation' => null, 'heroImage' => 'images/mawrid-hospitality-lounge.webp'])

<dialog class="mawrid-industry-contact-drawer mawrid-hospitality-drawer" id="lets-talk" data-industry-drawer data-industry-contact
    aria-labelledby="lets-talk-heading" aria-describedby="sector-inquiry-description"
    @if(session('success') || session('error') || $errors->any()) data-industry-feedback @endif>
    <header class="mawrid-hospitality-drawer-hero">
        <button type="button" data-industry-drawer-close aria-label="{{ __('Close') }}">
            <x-icon name="close" size="20"/>
        </button>
        <div>
            <p class="mawrid-hospitality-drawer-context">
                @foreach($operations as $key => $operation)
                    <span data-drawer-context="{{ $key }}" @if($selectedOperation !== $key) hidden @endif>{{ __($operation['label']) }}</span>
                @endforeach
                <span data-drawer-context="" @if($selectedOperation) hidden @endif>{{ $industryLabel }}</span>
            </p>
            <h2 id="lets-talk-heading" tabindex="-1" autofocus>{{ __("Let's Talk") }}</h2>
            <p id="sector-inquiry-description">{{ __('Share your contact details and the Mawrid team can follow up by email.') }}</p>
        </div>
    </header>
    <div class="mawrid-hospitality-inquiry-body" data-industry-drawer-scroll>
        @if(session('success'))
            <x-success-toast/>
            <section class="mawrid-hospitality-receipt" data-inquiry-receipt>
                <span class="mawrid-hospitality-receipt-icon"><x-icon name="check" size="24"/></span>
                <h3 tabindex="-1" data-inquiry-receipt-heading>{{ __('Inquiry received') }}</h3>
                <p role="status">{{ __(session('success')) }}</p>
                <button type="button" class="mawrid-button" data-industry-drawer-close>{{ __('Back to :industry', ['industry' => $industryLabel]) }}</button>
            </section>
        @else
            <x-flash/>
        @endif

        <form id="sector-inquiry-form" class="mawrid-hospitality-brief" method="POST" action="{{ route('industries.'.$industry.'.inquiry') }}"
            aria-labelledby="lets-talk-heading" @if(session('success')) hidden @endif>
            @csrf
            <input type="hidden" name="industry" value="{{ $industry }}">
            <fieldset class="mawrid-hospitality-contact">
                <legend>{{ __('Your contact details') }}</legend>
                <div class="mawrid-hospitality-contact-fields">
                    <label class="mawrid-hospitality-field">
                        <span>{{ __('Name') }}</span>
                        <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                    </label>
                    <label class="mawrid-hospitality-field">
                        <span>{{ __('Company Name') }}</span>
                        <input name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160" required>
                    </label>
                    <label class="mawrid-hospitality-field">
                        <span>{{ __('Work email') }}</span>
                        <input name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                    </label>
                </div>
            </fieldset>

            <details class="mawrid-hospitality-brief-details" @if($errors->has('operation') || $errors->has('supplies') || $errors->has('supplies.*') || $errors->has('message')) open @endif>
                <summary>
                    <span class="mawrid-hospitality-brief-icon"><x-icon name="bag" size="20"/></span>
                    <span class="mawrid-hospitality-brief-summary">
                        <strong>{{ __('Add sourcing details') }} <small>{{ __('Optional') }}</small></strong>
                        <span class="mawrid-hospitality-brief-hint">{{ __($industry === 'banking' ? 'Branch supplies, approvals, or contracts' : 'Supplies, quantities, or delivery dates') }}</span>
                        <span class="mawrid-hospitality-brief-added">{{ __('Supplies added') }}</span>
                    </span>
                    <x-icon name="chevron" size="18" class="mawrid-hospitality-brief-chevron"/>
                </summary>
                <div class="mawrid-hospitality-brief-content">
                    <fieldset class="mawrid-hospitality-operation-picker">
                        <legend>{{ __('What are you buying for?') }}</legend>
                        <div class="mawrid-hospitality-operation-options">
                            @foreach($operations as $key => $operation)
                                <label>
                                    <input type="radio" name="operation" value="{{ $key }}" @checked($selectedOperation === $key) data-drawer-art="{{ asset($operation['image']) }}">
                                    <x-icon :name="$operation['icon']" size="20"/>
                                    <span>{{ __($operation['label']) }}</span>
                                </label>
                            @endforeach
                            <label>
                                <input type="radio" name="operation" value="" data-drawer-art="{{ asset($heroImage) }}" @checked(!$selectedOperation)>
                                <x-icon name="box" size="20"/>
                                <span>{{ __('General inquiry') }}</span>
                            </label>
                        </div>
                    </fieldset>

                    <fieldset class="mawrid-hospitality-sourcing">
                        <legend>{{ __('What supplies do you need?') }}</legend>
                        <p class="mawrid-hospitality-sourcing-hint">{{ __('Select any items to include in your inquiry.') }}</p>
                        <div class="mawrid-hospitality-supply-options">
                            @foreach($operations as $key => $operation)
                                @foreach($operation['supplies'] as $supply)
                                    <label data-supply-operation="{{ $key }}">
                                        <input type="checkbox" name="supplies[]" value="{{ $supply }}" @checked(in_array($supply, (array) old('supplies', []), true))>
                                        <span>{{ __($supply) }}</span>
                                    </label>
                                @endforeach
                            @endforeach
                        </div>
                        <label class="mawrid-hospitality-field">
                            <span>{{ __('Additional details') }}</span>
                            <textarea name="message" rows="2" maxlength="1200" aria-describedby="hospitality-supply-hint">{{ old('message') }}</textarea>
                        </label>
                        <p id="hospitality-supply-hint" class="mawrid-hospitality-sourcing-hint">{{ __('You can include quantities, delivery locations, or a target date.') }}</p>
                    </fieldset>
                </div>
            </details>
        </form>
    </div>
    <footer class="mawrid-hospitality-inquiry-action" data-industry-drawer-action @if(session('success')) hidden @endif>
        <button class="mawrid-button mawrid-hospitality-submit" type="submit" form="sector-inquiry-form">
            {{ __('Send inquiry') }} <x-icon name="arrow" size="18"/>
        </button>
    </footer>
</dialog>
