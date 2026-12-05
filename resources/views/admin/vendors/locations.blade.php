<div class="vendor-editor-locations vendor-editor-field-wide" data-vendor-locations data-url="{{ route('admin.vendors.locations') }}"
    data-loading="{{ __('vendors.location_loading') }}" data-empty="{{ __('vendors.location_empty') }}" data-failed="{{ __('vendors.location_failed') }}">
    @foreach(['country' => $country, 'city' => $city] as $field => $location)
        @php($nameColumn = app()->isLocale('ar') ? 'name_ar' : 'name_en')
        <div class="vendor-editor-field" data-location="{{ $field }}">
            <span class="vendor-location-label" id="vendor-{{ $field }}-label">{{ __('vendors.'.$field) }}</span>
            <input type="hidden" name="{{ $field }}_id" value="{{ $location?->id }}" data-location-value>
            <details class="vendor-location-picker">
                <summary aria-labelledby="vendor-{{ $field }}-label vendor-{{ $field }}-selection"
                    aria-disabled="{{ $field === 'city' && !$country ? 'true' : 'false' }}">
                    <span id="vendor-{{ $field }}-selection" data-location-selection data-placeholder="{{ __('vendors.choose_'.$field) }}">{{ $location?->{$nameColumn} ?? __('vendors.choose_'.$field) }}</span>
                </summary>
                <div class="vendor-location-menu">
                    <input type="search" maxlength="100" placeholder="{{ __('vendors.search_'.$field) }}" aria-label="{{ __('vendors.search_'.$field) }}" autocomplete="off" data-location-search>
                    <button type="button" class="vendor-location-clear" data-location-clear>{{ __('vendors.clear_location') }}</button>
                    <p class="vendor-location-feedback" data-location-feedback role="status"></p>
                    <ul class="vendor-location-results" data-location-results></ul>
                </div>
            </details>
            @if(!$location && $vendor->{$field})
                <small>{{ __('vendors.legacy_location', ['name' => $vendor->{$field}]) }}</small>
            @endif
            @error($field.'_id')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
    @endforeach
</div>
