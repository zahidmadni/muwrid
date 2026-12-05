<link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v={{ filemtime(public_path('css/searchable-select.css')) }}">
<template id="searchable-select-template">
    <div class="searchable-select" popover="manual" role="dialog" aria-label="{{ __('dropdown.choose_option') }}">
        <input class="searchable-select-query" type="search" autocomplete="off"
               aria-label="{{ __('dropdown.search') }}" placeholder="{{ __('dropdown.search') }}">
        <div class="searchable-select-options" role="group" aria-label="{{ __('dropdown.options') }}"></div>
        <p class="searchable-select-empty" role="status" data-message="{{ __('dropdown.no_results') }}"></p>
    </div>
</template>
<script src="{{ asset('js/searchable-select.js') }}?v={{ filemtime(public_path('js/searchable-select.js')) }}" defer></script>
