<div id="buying-list" data-buying-list>
    <div class="mawrid-list-copy">
        <h3 id="buying-list-heading">{{ __('Get a quote from your buying list') }}</h3>
        <p>{{ __('Paste items and quantities or import a CSV or text file. Review your list before sending.') }}</p>
    </div>
    <div class="mawrid-list-form">
        <label for="purchase-list">{{ __('Items and quantities') }}</label>
        <textarea id="purchase-list" name="purchase_list" rows="4" maxlength="4000"
            @error('purchase_list', 'quoteDraft') aria-invalid="true" aria-describedby="purchase-list-error" @enderror
            placeholder="{{ __('Example: 250 shipping cartons and 40 rolls of packing tape') }}">{{ old('purchase_list', old('message')) }}</textarea>
        @error('purchase_list', 'quoteDraft')
            <p id="purchase-list-error" role="alert">{{ $message }}</p>
        @enderror
        <div class="mawrid-list-actions">
            <button class="mawrid-list-import" type="button" data-import-button hidden>
                <x-icon name="file" size="19"/> {{ __('Import CSV or text') }} <x-icon name="plus" size="17"/>
            </button>
        </div>
        <input type="file" data-import-file accept=".csv,.txt" aria-label="{{ __('Import CSV or text') }}" hidden>
        <span data-import-status role="status"
        data-starter-added="{{ __('Starter list added. Edit the quantities before continuing.') }}"
        data-starter-present="{{ __('These items are already in your buying list.') }}"
            data-success="{{ __('List imported. Review it before continuing.') }}"
            data-invalid="{{ __('Choose a CSV or text file.') }}"
            data-too-long="{{ __('The list is too long. Use up to 4,000 characters.') }}"
            data-unreadable="{{ __('This file could not be read. Paste your list instead.') }}"></span>
    </div>
</div>
