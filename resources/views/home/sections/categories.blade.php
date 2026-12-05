@php
    $locale = app()->getLocale();
    $buyUrl = auth()->check() ? route(auth()->user()->canAccessPlatform() ? 'dashboard' : 'marketplace') : route('register');
    $photographedCategories = ['water', 'tissue', 'box', 'pens', 'cleaner', 'shield', 'grid', 'building', 'coffee'];
    $categoryExamples = [
        'Plastic Products' => 'Storage totes, plastic containers, bins, and lids.',
        'Paper & Tissue Products' => 'Facial tissues, paper towels, napkins, and toilet rolls.',
        'Packaging Materials' => 'Shipping cartons, packing tape, stretch film, and protective fill.',
        'Stationery & Office Supplies' => 'Notebooks, pens, folders, copy paper, and desk accessories.',
        'Cleaning Products' => 'Surface cleaners, hand wash, microfiber cloths, and brushes.',
        'Safety Products & Equipment' => 'Safety helmets, protective gloves, goggles, and high-visibility wear.',
        'Warehouse Racking & Shelving' => 'Pallet racking, shelving units, and storage accessories.',
        'Office Furniture' => 'Desks, task chairs, workstations, and storage cabinets.',
        'Kitchen, Coffee & Tea Supplies' => 'Coffee, tea, cups, kettles, and pantry supplies.',
        'Customized Products' => 'Made-to-measure packaging, worktables, quality-control tables, and trolleys.',
    ];
@endphp

<section class="mawrid-sourcing" id="categories">
    <div class="mawrid-shell mawrid-section">
        <x-flash/>
        <form class="mawrid-sourcing-options" method="POST" action="{{ route('home.quote-draft') }}" data-quote-picker>
            @csrf
            <a class="mawrid-quote-shortcut" href="#quote-brief" data-quote-shortcut hidden>
                <span>{{ __('site.your_quote_request') }}</span>
                <span data-quote-shortcut-count></span>
                <x-icon name="arrow" size="17"/>
            </a>
            <div class="mawrid-sourcing-catalogue-main">
                <fieldset class="mawrid-quote-picker" id="quote-categories">
                    <legend>{{ __('site.product_categories') }}</legend>
                    <div class="mawrid-catalogue-toolbar" data-catalogue-toolbar hidden>
                        <label class="mawrid-category-search">
                            <x-icon name="search" size="18"/>
                            <input type="search" data-category-search aria-label="{{ __('site.search_categories') }}" placeholder="{{ __('site.search_categories') }}">
                        </label>
                        <details class="mawrid-catalogue-type" data-category-dropdown>
                            <summary>
                                <span data-category-dropdown-label>{{ __('site.all_categories') }}</span>
                                <x-icon name="chevron" size="16"/>
                            </summary>
                            <div class="mawrid-category-dropdown-panel">
                                <label class="mawrid-category-search">
                                    <x-icon name="search" size="18"/>
                                    <input type="search" data-category-dropdown-search aria-label="{{ __('site.find_a_filter') }}" placeholder="{{ __('site.find_a_filter') }}">
                                </label>
                                <div class="mawrid-category-dropdown-options">
                                    @foreach([
                                        '' => 'All categories',
                                        'tissue pens building coffee cleaner' => 'Office restocking',
                                        'box water grid notebook' => 'Packing & dispatch',
                                        'cleaner shield grid water' => 'Facilities & safety',
                                    ] as $types => $label)
                                        <button type="button" data-category-option data-category-types="{{ $types }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ __($label) }}</button>
                                    @endforeach
                                    @foreach($sections['categories'] as $category)
                                        <button type="button" data-category-option data-category-key="{{ App\Services\HomepageContent::categoryKey($category) }}" aria-pressed="false">{{ $category['title_'.$locale] }}</button>
                                    @endforeach
                                    <p data-category-dropdown-empty role="status" hidden>{{ __('site.no_matching_categories') }}</p>
                                </div>
                            </div>
                        </details>
                        <button type="button" class="mawrid-selection-filter" data-selection-filter aria-pressed="false">
                            <x-icon name="check" size="16"/> {{ __('site.selected_only') }}
                        </button>
                    </div>
                    @foreach($errors->getBag('quoteDraft')->getMessages() as $field => $messages)
                        @if($field === 'categories' || str_starts_with($field, 'categories.'))
                            <p role="alert">{{ $messages[0] }}</p>
                        @endif
                    @endforeach
                    <div class="mawrid-category-grid" id="category-results">
                        @foreach($sections['categories'] as $category)
                            @php
                                $categoryKey = App\Services\HomepageContent::categoryKey($category);
                                $art = $category['art'] ?? '';
                                $categoryPhoto = in_array($art, $photographedCategories, true) ? 'images/categories/'.$art.'.webp' : null;
                                $examples = $categoryExamples[$category['title_en']] ?? null;
                            @endphp
                            <div class="mawrid-category-tile" data-category-art="{{ $art }}" @if($examples) data-category-examples="{{ __($examples) }}" @endif>
                                <label class="mawrid-category">
                                    <input type="checkbox" name="categories[]" value="{{ $categoryKey }}" @checked(isset($quoteCategories[$categoryKey]))>
                                    @include('home.category-art', ['categoryPhoto' => $categoryPhoto])
                                    <span class="mawrid-category-copy">
                                        <strong data-category-name>{{ $category['title_'.$locale] }}</strong>
                                        @if($examples)
                                            <span class="mawrid-category-examples">{{ __($examples) }}</span>
                                        @endif
                                    </span>
                                    <span class="mawrid-category-select" aria-hidden="true">
                                        <x-icon name="plus" size="17"/><x-icon name="check" size="17"/>
                                    </span>
                                </label>
                                @if($examples)
                                    <button type="button" class="mawrid-category-preview" data-category-preview hidden
                                        aria-label="{{ __('site.explore_category', ['category' => $category['title_'.$locale]]) }}">
                                        {{ __('site.quick_view') }} <x-icon name="arrow" size="17"/>
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mawrid-catalogue-footer" data-catalogue-footer hidden>
                        <div class="mawrid-catalogue-results">
                            <span data-catalogue-count
                                data-range-label="{{ __('site.first_last_of_total_categories', ['first' => ':first', 'last' => ':last', 'total' => ':total']) }}"
                                data-empty-label="{{ __('site.no_matching_categories') }}" role="status"></span>
                            <button type="button" data-select-visible hidden
                                data-add-label="{{ __('site.add_categories_on_this_page') }}"
                                data-limit-label="{{ __('site.adding_these_would_exceed_the_40_category_limit') }}">
                                <x-icon name="plus" size="16"/> <span></span>
                            </button>
                        </div>
                        <div class="mawrid-catalogue-pagination" role="group" aria-label="{{ __('site.category_pages') }}" data-catalogue-pagination hidden>
                            <button type="button" data-category-previous aria-controls="category-results">
                                <x-icon name="chevron" size="16"/> {{ __('site.previous') }}
                            </button>
                            <button type="button" data-category-next aria-controls="category-results">
                                {{ __('site.next') }} <x-icon name="chevron" size="16"/>
                            </button>
                        </div>
                    </div>
                </fieldset>
                @include('home.quote-starter-lists')
            </div>
            <div class="mawrid-quote-brief" id="quote-brief">
                <div class="mawrid-brief-summary">
                    <span class="mawrid-brief-icon"><x-icon name="file" size="24"/></span>
                    <h2>{{ __('site.your_quote_request') }}</h2>
                    <span data-quote-count data-count-label="{{ __('site.count_selected', ['count' => ':count']) }}" role="status">{{ __('site.count_selected', ['count' => count($quoteCategories)]) }}</span>
                </div>
                <div class="mawrid-brief-selections">
                    <p data-quote-empty @if($quoteCategories) hidden @endif>{{ __('site.select_categories_to_add_them_here_or_enter_items_from_your_buying_list_below') }}</p>
                    <ul data-quote-selection data-remove-label="{{ __('site.remove_category', ['category' => ':category']) }}" @if(!$quoteCategories) hidden @endif>
                        @foreach($quoteCategories as $category)
                            <li>{{ $category['title_'.$locale] }}</li>
                        @endforeach
                    </ul>
                </div>
                @include('home.buying-list')
                @include('home.saved-buying-list')
                <div class="mawrid-brief-footer">
                    <button class="mawrid-button mawrid-brief-submit" type="submit" data-review-quote>{{ __('site.continue_to_quote_request') }} <x-icon name="arrow" size="18"/></button>
                    <p><x-icon name="shield" size="16"/> {{ __('site.review_your_items_before_sending') }}</p>
                </div>
            </div>
            @include('home.quote-review')
        </form>
        <dialog class="mawrid-category-dialog" data-category-dialog aria-labelledby="category-dialog-title">
            <div class="mawrid-category-dialog-layout">
                <div class="mawrid-category-dialog-photo" data-category-dialog-photo></div>
                <button type="button" class="mawrid-category-dialog-close" data-category-preview-close aria-label="{{ __('site.close') }}" autofocus>
                    <x-icon name="close" size="21"/>
                </button>
                <div class="mawrid-category-dialog-body">
                    <h2 id="category-dialog-title"></h2>
                    <div class="mawrid-category-dialog-requests">
                        <span><x-icon name="box" size="21"/></span>
                        <div>
                            <h3>{{ __('site.typical_requests') }}</h3>
                            <p data-category-dialog-examples></p>
                        </div>
                    </div>
                </div>
            </div>
        </dialog>
    </div>
</section>
