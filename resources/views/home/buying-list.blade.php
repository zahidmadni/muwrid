<div id="buying-list" data-buying-list>
    <div class="mawrid-list-copy">
        <h3 id="buying-list-heading">{{ __('site.get_a_quote_from_your_buying_list') }}</h3>
        <p>{{ __('site.paste_items_and_quantities_or_import_a_csv_or_text_file_review_your_list_before_sending') }}</p>
    </div>
    <div class="mawrid-list-form">
        <label for="purchase-list">{{ __('site.items_and_quantities') }}</label>
        <textarea id="purchase-list" name="purchase_list" rows="4" maxlength="4000"
            @error('purchase_list', 'quoteDraft') aria-invalid="true" aria-describedby="purchase-list-error" @enderror
            placeholder="{{ __('site.example_250_shipping_cartons_and_40_rolls_of_packing_tape') }}">{{ old('purchase_list', old('message')) }}</textarea>
        @error('purchase_list', 'quoteDraft')
            <p id="purchase-list-error" role="alert">{{ $message }}</p>
        @enderror
        <div class="mawrid-list-actions">
            <button class="mawrid-list-import" type="button" data-import-button hidden>
                <x-icon name="file" size="19"/> {{ __('site.import_csv_or_text') }} <x-icon name="plus" size="17"/>
            </button>
        </div>
        <input type="file" data-import-file accept=".csv,.txt" aria-label="{{ __('site.import_csv_or_text') }}" hidden>
        <span data-import-status role="status"
        data-starter-added="{{ __('site.starter_list_added_edit_the_quantities_before_continuing') }}"
        data-starter-present="{{ __('site.these_items_are_already_in_your_buying_list') }}"
            data-success="{{ __('site.list_imported_review_it_before_continuing') }}"
            data-invalid="{{ __('site.choose_a_csv_or_text_file') }}"
            data-too-long="{{ __('site.the_list_is_too_long_use_up_to_4_000_characters') }}"
            data-unreadable="{{ __('site.this_file_could_not_be_read_paste_your_list_instead') }}"></span>
    </div>
</div>
