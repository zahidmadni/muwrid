@php
    $headingTag = $standalone ? 'h1' : 'h2';
    $locale = app()->getLocale();
@endphp

<section class="mawrid-tint mawrid-capabilities" id="features">
    <div class="mawrid-shell mawrid-section">
        <div class="mawrid-section-heading"><div><{{ $headingTag }}>{{ __('site.features') }}</{{ $headingTag }}><p>{{ __('site.how_mawrid_supports_your_procurement_team') }}</p></div></div>
        @php($featureIcons = ['bag', 'grid', 'box', 'shield', 'file', 'building', 'clock', 'leaf', 'users'])
        <div class="mawrid-feature-grid">
            @foreach($sections['features'] as $feature)
                <article class="mawrid-feature">
                    <x-icon :name="$featureIcons[$loop->index % count($featureIcons)]" size="24"/>
                    <h3>{{ $feature['title_'.$locale] }}</h3>
                    <p>{{ $feature['text_'.$locale] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
