<section class="mawrid-saved-list" data-saved-list hidden aria-labelledby="saved-list-heading"
    @guest data-register-url="{{ route('register', ['from' => 'quote']) }}" @endguest
    @if(auth()->check() && request()->query('resume') === 'quote') data-resume-list @endif
    data-saved="{{ __('site.buying_list_saved_on_this_device') }}"
    data-restored="{{ __('site.saved_items_added_to_your_current_quote') }}"
    data-removed="{{ __('site.saved_buying_list_removed') }}"
    data-empty="{{ __('site.add_categories_or_items_before_saving_a_list') }}"
    data-unavailable="{{ __('site.this_browser_could_not_save_or_restore_your_list') }}"
    data-over-limit="{{ __('site.the_combined_list_exceeds_4_000_characters_or_40_categories_remove_some_items_before_restoring') }}">
    <div class="mawrid-saved-heading">
        <x-icon name="box" size="20"/>
        <div>
            <h3 id="saved-list-heading">{{ __('site.save_for_your_next_quote') }}</h3>
            <p>{{ auth()->guest() ? __('site.save_this_list_on_your_device_then_create_a_workspace_to_continue') : __('site.keep_a_reusable_copy_of_your_categories_and_items_on_this_device') }}</p>
        </div>
    </div>
    <div class="mawrid-saved-preview" data-saved-preview hidden>
        <p data-saved-preview-text></p>
        <div class="mawrid-saved-actions">
            <button type="button" data-restore-list>{{ __('site.use_saved_list') }}</button>
            <button type="button" data-remove-list>{{ __('site.remove_saved_list') }}</button>
        </div>
    </div>
    <button type="button" class="mawrid-save-list-button" data-save-list>{{ auth()->guest() ? __('site.save_list_register') : __('site.save_current_list') }}</button>
    <p class="mawrid-saved-status" data-saved-status role="status"></p>
</section>
