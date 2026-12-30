@extends('layouts.admin')
@section('title', __('dashboard.homepage_studio'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-homepage-editor.css') }}?v={{ filemtime(public_path('css/admin-homepage-editor.css')) }}">
@endpush
@if($activeSection === 'banners')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('[data-banner-list]');
    const template = document.querySelector('[data-banner-template]');
    const count = document.querySelector('[data-banner-count]');
    const form = document.querySelector('#homepage-editor-form');
    const revision = form.elements.revision;
    const orderError = document.querySelector('[data-banner-order-error]');
    const orderSuccess = document.querySelector('[data-banner-order-success]');
    const orderStatus = document.querySelector('[data-banner-order-status]');
    const publishButtons = document.querySelectorAll('button[type="submit"][form="homepage-editor-form"], #homepage-editor-form button[type="submit"]');
    let draftId = 0;
    let pointerDrag = null;
    let savingOrder = false;
    let successTimeout;
    const cards = () => [...list.querySelectorAll('[data-banner-card]')];
    const savedCards = () => cards().filter((card) => /^\d+$/.test(card.dataset.bannerKey));
    const refresh = (renumberPositions = false) => {
        const rows = cards();
        rows.forEach((card, index) => {
            card.querySelector('.homepage-banner-number').textContent = String(index + 1).padStart(2, '0');
            const position = card.querySelector('[data-banner-position]');
            if (renumberPositions && position) position.value = index + 1;
            card.querySelector('[data-banner-move="up"]').disabled = index === 0;
            card.querySelector('[data-banner-move="down"]').disabled = index === rows.length - 1;
        });
        if (count) count.textContent = rows.length;
    };
    const dismissOrderSuccess = () => {
        clearTimeout(successTimeout);
        orderSuccess.hidden = true;
        orderStatus.textContent = '';
    };
    orderSuccess.querySelector('button').addEventListener('click', dismissOrderSuccess);

    const commitOrder = async (card, originalNext, before) => {
        const ordered = savedCards();
        if (ordered.every((row, index) => row === before[index])) {
            refresh(true);
            return;
        }

        savingOrder = true;
        publishButtons.forEach((button) => button.disabled = true);
        orderError.hidden = true;
        dismissOrderSuccess();
        try {
            const response = await fetch(form.action, {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({
                    sort_action: 'order',
                    revision: Number(revision.value),
                    order: ordered.map((row) => Number(row.dataset.bannerKey)),
                }),
            });
            if (!response.ok) throw new Error('Banner order save failed');
            revision.value = (await response.json()).revision;
            ordered.forEach((row, index) => {
                row.dataset.bannerKey = index;
                row.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/^sections\[banners\]\[\d+\]/, `sections[banners][${index}]`);
                });
            });
            refresh(true);
            orderSuccess.hidden = false;
            orderStatus.textContent = orderSuccess.querySelector('strong').textContent;
            successTimeout = setTimeout(dismissOrderSuccess, 2000);
        } catch {
            list.insertBefore(card, originalNext);
            refresh();
            orderError.hidden = false;
        } finally {
            savingOrder = false;
            publishButtons.forEach((button) => button.disabled = false);
        }
    };
    form.addEventListener('submit', (event) => {
        if (savingOrder) event.preventDefault();
    });
    const bindCard = (card) => {
        card.querySelectorAll('[data-banner-image-input]').forEach((input) => input.addEventListener('change', () => {
            const file = input.files?.[0];
            const preview = document.querySelector(input.dataset.previewTarget);
            if (!file || !preview) return;
            let image = preview.querySelector('img');
            if (!image) {
                preview.querySelector('.homepage-banner-empty')?.remove();
                image = document.createElement('img');
                preview.insertBefore(image, preview.firstChild);
            }
            image.src = URL.createObjectURL(file);
            preview.classList.add('has-image');
        }));
        card.querySelectorAll('[data-banner-copy]').forEach((input) => input.addEventListener('input', () => {
            const preview = card.querySelector(`[data-banner-preview-copy="${input.dataset.bannerCopy}"]`);
            if (preview) preview.textContent = input.value.trim() || preview.dataset.fallback;
            if (input.dataset.bannerCopy === 'title') {
                const heading = card.querySelector('[data-banner-heading]');
                if (heading) heading.textContent = input.value.trim() || heading.dataset.fallback;
            }
            if (input.dataset.bannerCopy === 'text') {
                const summary = card.querySelector('[data-banner-summary]');
                if (summary) summary.textContent = input.value.trim().slice(0, 76) || summary.dataset.fallback;
            }
        }));
        card.querySelectorAll('[data-banner-lang-toggle]').forEach((button) => button.addEventListener('click', () => {
            const language = button.dataset.bannerLangToggle;
            card.querySelectorAll('[data-banner-lang-toggle]').forEach((tab) => {
                const selected = tab === button;
                tab.classList.toggle('active', selected);
                tab.setAttribute('aria-pressed', String(selected));
            });
            card.querySelectorAll('[data-banner-lang-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.bannerLangPanel !== language;
            });
        }));
    };

    document.querySelector('[data-add-banner]')?.addEventListener('click', () => {
        if (savingOrder || pointerDrag) return;
        const card = template.content.firstElementChild.cloneNode(true);
        const key = `draft-${Date.now()}-${draftId++}`;
        card.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('[new]', `[${key}]`);
            if (field.type === 'checkbox') field.checked = field.name.endsWith('[active]');
            else if (field.type !== 'file') field.value = field.type === 'number' ? cards().length + 1 : '';
        });
        card.dataset.bannerKey = key;
        const previewSuffix = `draft-${draftId}`;
        card.querySelectorAll('[data-banner-preview]').forEach((preview) => {
            preview.dataset.bannerPreview = preview.dataset.bannerPreview.replace(/(desktop|mobile)-[^\s]+/, `$1-${previewSuffix}`);
        });
        card.querySelectorAll('[data-preview-target]').forEach((input) => {
            input.dataset.previewTarget = input.dataset.previewTarget.replace(/(desktop|mobile)-[^'\]]+/, `$1-${previewSuffix}`);
        });
        card.querySelectorAll('[data-banner-preview-copy]').forEach((copy) => copy.textContent = copy.dataset.fallback);
        cards().forEach((row) => {
            const body = row.querySelector('.homepage-banner-layout');
            if (body) body.hidden = true;
            const toggle = row.querySelector('[data-banner-toggle]');
            toggle?.setAttribute('aria-expanded', 'false');
        });
        list.insertBefore(card, template);
        bindCard(card);
        refresh(true);
        card.querySelector('.homepage-banner-layout').hidden = false;
        card.querySelector('[data-banner-toggle]').setAttribute('aria-expanded', 'true');
        card.scrollIntoView({behavior: 'smooth', block: 'center'});
    });

    list?.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-banner-toggle]');
        if (toggle) {
            const card = toggle.closest('[data-banner-card]');
            const body = card.querySelector('.homepage-banner-layout');
            if (body.hidden) {
                cards().filter((row) => row !== card).forEach((row) => {
                    const otherBody = row.querySelector('.homepage-banner-layout');
                    if (otherBody) otherBody.hidden = true;
                    row.querySelector('[data-banner-toggle]')?.setAttribute('aria-expanded', 'false');
                });
            }
            body.hidden = !body.hidden;
            toggle.setAttribute('aria-expanded', String(!body.hidden));
            return;
        }
        const remove = event.target.closest('[data-remove-draft]');
        if (remove && !savingOrder && !pointerDrag) {
            remove.closest('[data-banner-card]').remove();
            refresh(true);
            return;
        }
        const move = event.target.closest('[data-banner-move]');
        if (!move || savingOrder || pointerDrag) return;
        const card = move.closest('[data-banner-card]');
        const originalNext = card.nextElementSibling;
        const before = savedCards();
        if (move.dataset.bannerMove === 'up' && card.previousElementSibling?.matches('[data-banner-card]')) list.insertBefore(card, card.previousElementSibling);
        if (move.dataset.bannerMove === 'down' && originalNext?.matches('[data-banner-card]')) list.insertBefore(card, originalNext.nextElementSibling);
        refresh();
        commitOrder(card, originalNext, before);
    });

    list.addEventListener('pointerdown', (event) => {
        const handle = event.target.closest('[data-banner-drag-handle]');
        if (!handle || event.button !== 0 || pointerDrag || savingOrder || cards().length < 2) return;
        const card = handle.closest('[data-banner-card]');
        pointerDrag = {card, id: event.pointerId, x: event.clientX, y: event.clientY};
        list.setPointerCapture(event.pointerId);
        event.preventDefault();
    });

    list.addEventListener('pointermove', (event) => {
        const drag = pointerDrag;
        if (!drag || event.pointerId !== drag.id) return;
        if (!drag.preview) {
            if (Math.hypot(event.clientX - drag.x, event.clientY - drag.y) < 5) return;
            const header = drag.card.querySelector('.homepage-banner-card-head');
            const rect = header.getBoundingClientRect();
            drag.offsetX = drag.x - rect.left;
            drag.offsetY = drag.y - rect.top;
            drag.preview = header.cloneNode(true);
            drag.preview.classList.add('homepage-banner-drag-preview');
            drag.preview.style.width = `${rect.width}px`;
            drag.preview.setAttribute('aria-hidden', 'true');
            drag.preview.inert = true;
            document.body.append(drag.preview);
            drag.card.classList.add('is-dragging');
            list.classList.add('is-sorting');
        }

        drag.preview.style.transform = `translate3d(${event.clientX - drag.offsetX}px, ${event.clientY - drag.offsetY}px, 0)`;
        drag.target?.classList.remove('is-drop-before', 'is-drop-after');
        const rows = cards().filter((row) => row !== drag.card);
        const target = rows.find((row) => {
            const rect = row.getBoundingClientRect();
            return event.clientY < rect.top + rect.height / 2;
        });
        drag.target = target ?? rows.at(-1);
        drag.insertBefore = target ?? drag.target.nextElementSibling;
        drag.target.classList.add(target ? 'is-drop-before' : 'is-drop-after');
    });

    const finishPointerDrag = (event) => {
        const drag = pointerDrag;
        if (!drag || event.pointerId !== drag.id) return;
        pointerDrag = null;
        if (list.hasPointerCapture(drag.id)) list.releasePointerCapture(drag.id);
        drag.preview?.remove();
        drag.card.classList.remove('is-dragging');
        drag.target?.classList.remove('is-drop-before', 'is-drop-after');
        list.classList.remove('is-sorting');
        if (event.type !== 'pointerup' || !drag.target) return;

        const originalNext = drag.card.nextElementSibling;
        if (drag.insertBefore === drag.card || drag.insertBefore === originalNext) return;
        const before = savedCards();
        list.insertBefore(drag.card, drag.insertBefore);
        refresh();
        commitOrder(drag.card, originalNext, before);
    };
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((type) => {
        list.addEventListener(type, finishPointerDrag);
    });

    cards().forEach(bindCard);
    refresh();
});
</script>
@endpush
@endif
@section('content')
@php($editorTitles = ['business' => __('dashboard.business_profile'), 'banners' => __('dashboard.hero_banners'), 'categories' => __('dashboard.product_categories'), 'features' => __('dashboard.features'), 'steps' => __('dashboard.how_it_works')])
<div class="homepage-editor">
    <header class="homepage-editor-hero">
        <div class="homepage-editor-copy">
            <span class="homepage-editor-kicker"><i></i>{{ __('dashboard.website_content') }}</span>
            <h1>{{ $editorTitles[$activeSection] }}</h1>
            <p>{{ __('dashboard.edit_this_part_of_your_live_storefront') }}</p>
        </div>
        <div class="homepage-editor-actions">
            <a class="homepage-preview-link" href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="arrow" size="16"/> {{ __('dashboard.preview_live_site') }}</a>
            <button class="btn btn-primary" type="submit" form="homepage-editor-form"><x-icon name="check" size="17"/> {{ __('dashboard.publish_changes') }}</button>
        </div>
    </header>

    <form id="homepage-editor-form" class="homepage-editor-form" method="POST" action="{{ route('admin.homepage.update', ['section' => $activeSection]) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">

        @if($activeSection === 'business')
        <section class="homepage-settings-panel">
            <div class="homepage-section-heading">
                <span class="homepage-section-icon"><x-icon name="building" size="19"/></span>
                <div><span class="homepage-section-eyebrow">{{ __('dashboard.business_profile') }}</span><h2>{{ __('dashboard.business_details_and_trust_signals') }}</h2><p>{{ __('dashboard.keep_your_public_contact_details_and_company_information_current') }}</p></div>
            </div>
            <div class="homepage-settings-grid">
            @foreach([
                'customers' => 'Customers', 'products' => 'Products', 'delivery' => 'Delivery hours',
                'email' => 'Email address', 'phone' => 'Phone number', 'whatsapp' => 'WhatsApp number with country code',
                'address_en' => 'Address in English', 'address_ar' => 'Address in Arabic', 'map_url' => 'Google Maps link',
                'legal_name_en' => 'Registered company name in English', 'legal_name_ar' => 'Registered company name in Arabic', 'cr_number' => 'Commercial registration number',
                'vat_number' => 'VAT number', 'privacy_url' => 'Privacy policy link', 'returns_url' => 'Return and refund policy link',
                'linkedin_url' => 'LinkedIn link', 'instagram_url' => 'Instagram link',
            ] as $key => $label)
                <label class="homepage-editor-field"><span>{{ __($label) }}</span><input name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings[$key]) }}" @required(in_array($key, ['customers', 'products', 'delivery']))></label>
            @endforeach
            </div>
        </section>
        @else

        <div class="homepage-editor-sections">
        @foreach(['banners' => 'Hero banners', 'categories' => 'Product categories', 'features' => 'Features', 'steps' => 'How it works'] as $section => $label)
            @continue($section !== $activeSection)
            @php($sectionRows = old('sections.'.$section, $sections[$section]))
            <section class="homepage-editor-section homepage-editor-section-open">
                <div class="homepage-editor-section-body">
                    @if($section === 'banners')
                        <div class="homepage-banner-intro"><div><span class="homepage-section-eyebrow">{{ __('dashboard.front_page_feature') }}</span><h2>{{ __('dashboard.make_the_first_impression_count') }}</h2><p>{{ __('dashboard.choose_a_wide_desktop_image_and_a_tall_mobile_crop_for_each_banner') }}</p></div><div class="homepage-banner-toolbar"><span class="homepage-banner-total"><strong data-banner-count>{{ count($sectionRows) }}</strong> {{ __('dashboard.slides') }}</span><button class="btn btn-primary" type="button" data-add-banner><x-icon name="plus" size="16"/> {{ __('dashboard.add_banner') }}</button></div></div>
                    @endif
                    @if($section === 'banners')
                        <p class="homepage-banner-order-error" data-banner-order-error role="alert" hidden>{{ __('dashboard.banner_order_save_failed') }}</p>
                        <div class="sr-only" data-banner-order-status role="status"></div>
                        <div class="success-toast-stack" data-banner-order-success hidden>
                            <div class="success-toast">
                                <span class="success-toast-icon" aria-hidden="true"><x-icon name="check" size="20"/></span>
                                <strong>{{ __('dashboard.banner_order_updated') }}</strong>
                                <button class="success-toast-close" type="button" aria-label="{{ __('Dismiss') }}"><x-icon name="close" size="16"/></button>
                            </div>
                        </div>
                    @endif
                    <div class="homepage-banner-list" @if($section === 'banners') data-banner-list @endif>
                    @foreach($sectionRows + ['new' => []] as $index => $row)
                        @php($name = "sections[$section][$index]")
                        @if($section === 'banners')
                            @if($index === 'new')<template data-banner-template>@endif
                            <fieldset class="homepage-banner-card" data-banner-card data-banner-key="{{ $index }}">
                                <legend class="sr-only">{{ $row['title_'.app()->getLocale()] ?? ($index === 'new' ? __('dashboard.new_item') : __('dashboard.item_value1', ['value1' => $loop->iteration])) }}</legend>
                                <div class="homepage-banner-card-head"><div class="homepage-banner-card-title"><button type="button" class="homepage-banner-drag" data-banner-drag-handle aria-label="{{ __('dashboard.drag_to_reorder_banner') }}" title="{{ __('dashboard.drag_to_reorder_banner') }}">⠿</button><span class="homepage-banner-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><strong data-banner-heading data-fallback="{{ __('dashboard.new_banner') }}">{{ ($row['title_en'] ?? null) ?: __('dashboard.new_banner') }}</strong><small data-banner-summary data-fallback="{{ __('dashboard.no_supporting_text') }}">{{ \Illuminate\Support\Str::limit(trim($row['text_en'] ?? '') ?: __('dashboard.no_supporting_text'), 76) }}</small></div></div><div class="homepage-banner-tools"><button type="button" class="homepage-banner-move" data-banner-move="up" aria-label="{{ __('dashboard.move_banner_up') }}" title="{{ __('dashboard.move_banner_up') }}">↑</button><button type="button" class="homepage-banner-move" data-banner-move="down" aria-label="{{ __('dashboard.move_banner_down') }}" title="{{ __('dashboard.move_banner_down') }}">↓</button><label class="homepage-banner-enabled"><input type="checkbox" name="{{ $name }}[active]" value="1" @checked($row['active'] ?? $index === 'new')><span>{{ __('dashboard.active') }}</span></label><button type="button" class="homepage-banner-toggle" data-banner-toggle aria-expanded="{{ $index === 'new' ? 'true' : 'false' }}" aria-label="{{ __('dashboard.edit_banner') }}"><x-icon name="chevron" size="16"/></button></div></div>
                                <div class="homepage-banner-layout" @if($index !== 'new') hidden @endif>
                                    <div class="homepage-banner-media">
                                        <div class="homepage-banner-preview" data-banner-preview="desktop-{{ $loop->index }}">
                                            @if(!empty($sections[$section][$index]['desktop_image']))<img src="{{ \App\Services\UploadStorage::url($sections[$section][$index]['desktop_image']) }}" loading="lazy" alt="">@else<div class="homepage-banner-empty"><x-icon name="file" size="24"/><strong>{{ __('dashboard.desktop_artwork') }}</strong><span>{{ __('dashboard.wide_image_for_large_screens') }}</span></div>@endif
                                            <div class="homepage-banner-composition"><span>{{ __('dashboard.front_page_feature') }}</span><strong data-banner-preview-copy="title" data-fallback="{{ __('dashboard.your_next_announcement') }}">{{ ($row['title_en'] ?? null) ?: __('dashboard.your_next_announcement') }}</strong><p data-banner-preview-copy="text" data-fallback="{{ __('dashboard.add_a_short_supporting_message') }}">{{ ($row['text_en'] ?? null) ?: __('dashboard.add_a_short_supporting_message') }}</p><b data-banner-preview-copy="button" data-fallback="{{ __('dashboard.explore_more') }}">{{ ($row['button_en'] ?? null) ?: __('dashboard.explore_more') }}</b></div>
                                            <span class="homepage-banner-device">{{ __('dashboard.desktop') }} · 16:9</span>
                                        </div>
                                        <label class="homepage-banner-upload"><input type="file" name="{{ $name }}[desktop_image]" accept="image/jpeg,image/png,image/webp" data-banner-image-input data-preview-target="[data-banner-preview='desktop-{{ $loop->index }}']"><span><x-icon name="plus" size="15"/> {{ __('dashboard.choose_desktop_image') }}</span></label>
                                        <div class="homepage-banner-mobile-row">
                                            <div class="homepage-banner-mobile-preview" data-banner-preview="mobile-{{ $loop->index }}">@if(!empty($sections[$section][$index]['mobile_image']))<img src="{{ \App\Services\UploadStorage::url($sections[$section][$index]['mobile_image']) }}" loading="lazy" alt="">@else<x-icon name="file" size="16"/>@endif</div>
                                            <label class="homepage-banner-mobile-upload"><span>{{ __('dashboard.mobile_artwork') }} <small>4:5</small></span><input type="file" name="{{ $name }}[mobile_image]" accept="image/jpeg,image/png,image/webp" data-banner-image-input data-preview-target="[data-banner-preview='mobile-{{ $loop->index }}']"><em>{{ __('dashboard.choose_mobile_image') }}</em></label>
                                        </div>
                                    </div>
                                    <div class="homepage-banner-content">
                                        <div class="homepage-banner-language-switch" role="group" aria-label="{{ __('dashboard.banner_language') }}">
                                            <button type="button" class="active" data-banner-lang-toggle="en" aria-pressed="true" aria-label="{{ __('dashboard.english_content') }}">EN <span>{{ __('dashboard.english_content') }}</span></button>
                                            <button type="button" data-banner-lang-toggle="ar" aria-pressed="false" aria-label="{{ __('dashboard.arabic_content') }}">AR <span>{{ __('dashboard.arabic_content') }}</span></button>
                                        </div>
                                        <div class="homepage-banner-language-panel" data-banner-lang-panel="en">
                                            <div class="homepage-banner-copy-row">
                                                <label class="homepage-editor-field"><span>{{ __('dashboard.english_title') }}</span><input name="{{ $name }}[title_en]" value="{{ $row['title_en'] ?? '' }}" maxlength="180" data-banner-copy="title"></label>
                                                <label class="homepage-editor-field"><span>{{ __('dashboard.english_button_label') }}</span><input name="{{ $name }}[button_en]" value="{{ $row['button_en'] ?? '' }}" data-banner-copy="button"></label>
                                            </div>
                                            <label class="homepage-editor-field"><span>{{ __('dashboard.english_text') }}</span><textarea name="{{ $name }}[text_en]" maxlength="1500" rows="2" data-banner-copy="text">{{ $row['text_en'] ?? '' }}</textarea></label>
                                        </div>
                                        <div class="homepage-banner-language-panel" data-banner-lang-panel="ar" hidden>
                                            <div class="homepage-banner-copy-row">
                                                <label class="homepage-editor-field"><span>{{ __('dashboard.arabic_title') }}</span><input dir="rtl" name="{{ $name }}[title_ar]" value="{{ $row['title_ar'] ?? '' }}" maxlength="180"></label>
                                                <label class="homepage-editor-field"><span>{{ __('dashboard.arabic_button_label') }}</span><input dir="rtl" name="{{ $name }}[button_ar]" value="{{ $row['button_ar'] ?? '' }}"></label>
                                            </div>
                                            <label class="homepage-editor-field"><span>{{ __('dashboard.arabic_text') }}</span><textarea dir="rtl" name="{{ $name }}[text_ar]" maxlength="1500" rows="2">{{ $row['text_ar'] ?? '' }}</textarea></label>
                                        </div>
                                        <div class="homepage-banner-meta-fields">
                                            <label class="homepage-editor-field"><span>{{ __('dashboard.button_link') }}</span><input name="{{ $name }}[link]" value="{{ $row['link'] ?? '' }}" placeholder="/categories or https://…"></label>
                                            <label class="homepage-editor-field homepage-order-field"><span>{{ __('dashboard.display_order') }}</span><input name="{{ $name }}[position]" type="number" min="0" max="999" value="{{ $row['position'] ?? ($index === 'new' ? 999 : $index * 10) }}" data-banner-position required></label>
                                            @if($index !== 'new')<label class="homepage-editor-toggle homepage-editor-remove"><input type="checkbox" name="{{ $name }}[remove]" value="1" @checked($row['remove'] ?? false)><span>{{ __('dashboard.remove_this_item') }}</span></label>@else<button type="button" class="homepage-banner-discard" data-remove-draft>{{ __('dashboard.discard_new_banner') }}</button>@endif
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                            @if($index === 'new')</template>@endif
                        @else
                        <fieldset class="homepage-editor-row">
                            <legend>{{ $row['title_'.app()->getLocale()] ?? ($index === 'new' ? __('dashboard.new_item') : __('dashboard.item_value1', ['value1' => $loop->iteration])) }}</legend>
                            <div class="homepage-editor-fields">
                                <label class="homepage-editor-field"><span>{{ __('dashboard.english_title') }}</span><input name="{{ $name }}[title_en]" value="{{ $row['title_en'] ?? '' }}" maxlength="180"></label>
                                <label class="homepage-editor-field"><span>{{ __('dashboard.arabic_title') }}</span><input dir="rtl" name="{{ $name }}[title_ar]" value="{{ $row['title_ar'] ?? '' }}" maxlength="180"></label>
                                @if($section === 'features')
                                    <label class="homepage-editor-field homepage-editor-field-wide"><span>{{ __('dashboard.english_text') }}</span><textarea name="{{ $name }}[text_en]" maxlength="1500">{{ $row['text_en'] ?? '' }}</textarea></label>
                                    <label class="homepage-editor-field homepage-editor-field-wide"><span>{{ __('dashboard.arabic_text') }}</span><textarea dir="rtl" name="{{ $name }}[text_ar]" maxlength="1500">{{ $row['text_ar'] ?? '' }}</textarea></label>
                                @endif
                                @if($section === 'categories')
                                    <label class="homepage-editor-field"><span>{{ __('dashboard.category_illustration') }}</span><select name="{{ $name }}[art]">@foreach(App\Services\HomepageContent::CATEGORY_ART as $art)<option value="{{ $art }}" @selected(($row['art'] ?? null) === $art)>{{ __($art) }}</option>@endforeach</select></label>
                                @endif
                                @foreach(match ($section) {'categories' => ['image' => 'Category image'], default => []} as $field => $imageLabel)
                                    <label class="homepage-editor-field homepage-editor-upload"><span>{{ __($imageLabel) }}</span>@if(!empty($sections[$section][$index][$field]))<img src="{{ \App\Services\UploadStorage::url($sections[$section][$index][$field]) }}" loading="lazy" alt="">@endif<input type="file" name="{{ $name }}[{{ $field }}]" accept="image/jpeg,image/png,image/webp"></label>
                                @endforeach
                                <label class="homepage-editor-field homepage-order-field"><span>{{ __('dashboard.display_order') }}</span><input name="{{ $name }}[position]" type="number" min="0" max="999" value="{{ $row['position'] ?? ($index === 'new' ? 999 : $index * 10) }}" required></label>
                                @if($index !== 'new')<label class="homepage-editor-toggle homepage-editor-remove"><input type="checkbox" name="{{ $name }}[remove]" value="1" @checked($row['remove'] ?? false)><span>{{ __('dashboard.remove_this_item') }}</span></label>@endif
                            </div>
                        </fieldset>
                        @endif
                    @endforeach
                    </div>
                </div>
            </section>
        @endforeach
        </div>
        @endif

        <footer class="homepage-editor-footer">
            <span class="homepage-publish-note"><i></i>{{ __('dashboard.changes_go_live_after_you_publish') }}</span>
            <button class="btn btn-primary" type="submit"><x-icon name="check" size="17"/> {{ __('dashboard.publish_changes') }}</button>
        </footer>
    </form>
</div>
@endsection
