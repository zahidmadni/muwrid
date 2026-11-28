@extends('layouts.admin')
@section('title', __('Homepage'))
@section('content')
<div class="page-heading"><h1>{{ __('Homepage') }}</h1></div>
<form class="form-stack" method="POST" action="{{ route('admin.homepage.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    <fieldset class="panel" style="padding: 24px">
        <legend>{{ __('Business statistics and contact information') }}</legend>
        <div class="form-grid">
        @foreach([
            'customers' => 'Customers', 'products' => 'Products', 'delivery' => 'Delivery hours',
            'email' => 'Email address', 'phone' => 'Phone number', 'whatsapp' => 'WhatsApp number with country code',
            'address_en' => 'Address in English', 'address_ar' => 'Address in Arabic', 'map_url' => 'Google Maps link',
            'vat_number' => 'VAT number', 'privacy_url' => 'Privacy policy link', 'returns_url' => 'Return and refund policy link',
            'linkedin_url' => 'LinkedIn link', 'instagram_url' => 'Instagram link',
        ] as $key => $label)
            <label>{{ __($label) }}<input name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings[$key]) }}"
                @required(in_array($key, ['customers', 'products', 'delivery']))></label>
        @endforeach
        </div>
    </fieldset>
    @foreach(['banners' => 'Banners', 'categories' => 'Product categories', 'features' => 'Features', 'steps' => 'How It Works'] as $section => $label)
        <details class="panel" style="padding: 24px">
            <summary>{{ __($label) }}</summary>
            @foreach(old('sections.'.$section, $sections[$section]) + ['new' => []] as $index => $row)
                <fieldset class="form-grid" style="margin-block: 24px">
                    <legend>{{ $row['title_'.app()->getLocale()] ?? __('Add an item') }}</legend>
                    @php($name = "sections[$section][$index]")
                    <label>{{ __('English title') }}<input name="{{ $name }}[title_en]" value="{{ $row['title_en'] ?? '' }}" maxlength="180"></label>
                    <label>{{ __('Arabic title') }}<input dir="rtl" name="{{ $name }}[title_ar]" value="{{ $row['title_ar'] ?? '' }}" maxlength="180"></label>
                    @if(in_array($section, ['banners', 'features']))
                        <label>{{ __('English text') }}<textarea name="{{ $name }}[text_en]" maxlength="1500">{{ $row['text_en'] ?? '' }}</textarea></label>
                        <label>{{ __('Arabic text') }}<textarea dir="rtl" name="{{ $name }}[text_ar]" maxlength="1500">{{ $row['text_ar'] ?? '' }}</textarea></label>
                    @endif
                    @if($section === 'banners')
                        <label>{{ __('English button label') }}<input name="{{ $name }}[button_en]" value="{{ $row['button_en'] ?? '' }}"></label>
                        <label>{{ __('Arabic button label') }}<input dir="rtl" name="{{ $name }}[button_ar]" value="{{ $row['button_ar'] ?? '' }}"></label>
                        <label>{{ __('Button link') }}<input name="{{ $name }}[link]" value="{{ $row['link'] ?? '' }}"></label>
                        <label><input type="checkbox" name="{{ $name }}[active]" value="1" @checked($row['active'] ?? $index === 'new')> {{ __('Active') }}</label>
                    @endif
                    @if($section === 'categories')
                        <label>{{ __('Category illustration') }}
                            <select name="{{ $name }}[art]">
                                @foreach(App\Services\HomepageContent::CATEGORY_ART as $art)
                                    <option value="{{ $art }}" @selected(($row['art'] ?? null) === $art)>{{ __($art) }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    @foreach(match ($section) {
                        'banners' => ['desktop_image' => 'Desktop image', 'mobile_image' => 'Mobile image'],
                        'categories' => ['image' => 'Category image'],
                        default => [],
                    } as $field => $imageLabel)
                        <label>{{ __($imageLabel) }}
                            @if(!empty($sections[$section][$index][$field]))
                                <img src="{{ asset('storage/'.$sections[$section][$index][$field]) }}" width="84" loading="lazy" alt="">
                            @endif
                            <input type="file" name="{{ $name }}[{{ $field }}]" accept="image/jpeg,image/png,image/webp">
                        </label>
                    @endforeach
                    <label>{{ __('Display order') }}<input name="{{ $name }}[position]" type="number" min="0" max="999" value="{{ $row['position'] ?? ($index === 'new' ? 999 : $index * 10) }}" required></label>
                    @if($index !== 'new')
                        <label><input type="checkbox" name="{{ $name }}[remove]" value="1" @checked($row['remove'] ?? false)> {{ __('Remove') }}</label>
                    @endif
                </fieldset>
            @endforeach
        </details>
    @endforeach
    <a href="{{ route('admin.help.edit') }}" class="text-link">{{ __('Manage help and FAQs') }}</a>
    <button class="btn btn-primary" type="submit">{{ __('Save changes') }}</button>
</form>
@endsection
