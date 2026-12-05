<span class="mawrid-category-image">
    @if(!empty($category['image']))
        <img src="{{ \App\Services\UploadStorage::url($category['image']) }}" alt="" width="240" height="180" loading="lazy">
    @elseif(!empty($categoryPhoto))
        <img src="{{ asset($categoryPhoto) }}" alt="" width="508" height="336" loading="lazy" decoding="async">
    @elseif(in_array($category['art'] ?? '', ['box', 'shield', 'grid', 'building']))
        <span class="mawrid-category-icon"><x-icon :name="$category['art']" size="27"/></span>
    @else
        <x-product-art :type="$category['art'] ?? 'paper'"/>
    @endif
</span>
