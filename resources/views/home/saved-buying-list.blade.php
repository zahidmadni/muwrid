<section class="mawrid-saved-list" data-saved-list hidden aria-labelledby="saved-list-heading"
    @guest data-register-url="{{ route('register', ['from' => 'quote']) }}" @endguest
    @if(auth()->check() && request()->query('resume') === 'quote') data-resume-list @endif
    data-saved="{{ __('Buying list saved on this device.') }}"
    data-restored="{{ __('Saved items added to your current quote.') }}"
    data-removed="{{ __('Saved buying list removed.') }}"
    data-empty="{{ __('Add categories or items before saving a list.') }}"
    data-unavailable="{{ __('This browser could not save or restore your list.') }}"
    data-over-limit="{{ __('The combined list exceeds 4,000 characters or 40 categories. Remove some items before restoring.') }}">
    <div class="mawrid-saved-heading">
        <x-icon name="box" size="20"/>
        <div>
            <h3 id="saved-list-heading">{{ __('Save for your next quote') }}</h3>
            <p>{{ auth()->guest() ? __('Save this list on your device, then create a workspace to continue.') : __('Keep a reusable copy of your categories and items on this device.') }}</p>
        </div>
    </div>
    <div class="mawrid-saved-preview" data-saved-preview hidden>
        <p data-saved-preview-text></p>
        <div class="mawrid-saved-actions">
            <button type="button" data-restore-list>{{ __('Use saved list') }}</button>
            <button type="button" data-remove-list>{{ __('Remove saved list') }}</button>
        </div>
    </div>
    <button type="button" class="mawrid-save-list-button" data-save-list>{{ auth()->guest() ? __('Save list & register') : __('Save current list') }}</button>
    <p class="mawrid-saved-status" data-saved-status role="status"></p>
</section>
