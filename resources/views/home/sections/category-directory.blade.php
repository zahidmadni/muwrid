@if($sections['categories'])
    <section class="mawrid-shell mawrid-section" id="categories" aria-labelledby="category-directory-heading">
        <div class="mawrid-section-heading">
            <h2 id="category-directory-heading">{{ __('site.product_categories') }}</h2>
            <a class="mawrid-button outline" href="{{ route('categories') }}">{{ __('site.all_categories') }}</a>
        </div>
        <div class="mawrid-category-directory">
            @foreach($sections['categories'] as $category)
                @php($categoryKey = App\Services\HomepageContent::categoryKey($category))
                <a href="{{ route('categories', ['categories' => [$categoryKey]]) }}">
                    @include('home.category-art')
                    <strong>{{ $category['title_'.$locale] }}</strong>
                </a>
            @endforeach
        </div>
    </section>
@endif
