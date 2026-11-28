@if($isActive)<x-flash/>@endif
@if($inquiry === 'supplier')<p>{{ __('Share your company details and product categories to begin your supplier application.') }}</p>@endif
<form class="mawrid-inquiry-form" @if($inquiry === 'quote') id="quote-request-form" @endif method="POST" action="{{ route('home.inquiries', $inquiry) }}">
    @csrf
    @if($inquiry === 'quote')
        <div class="full mawrid-quote-summary">
            <strong>{{ __('Selected categories') }}</strong>
            @if($quoteCategories)
                <ul>
                    @foreach($quoteCategories as $key => $category)
                        <li>{{ $category['title_'.app()->getLocale()] }}<input type="hidden" name="categories[]" value="{{ $key }}"></li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('categories', ['categories' => array_keys($quoteCategories)]) }}">{{ $quoteCategories ? __('Edit category selection') : __('Select categories') }}</a>
        </div>
    @endif
    @if($inquiry !== 'contact')
        <label>{{ __('Company name') }}<input name="company" value="{{ $isActive ? old('company') : '' }}" autocomplete="organization" maxlength="160" required></label>
    @endif
    <label>{{ __('Contact person') }}<input name="name" value="{{ $isActive ? old('name') : '' }}" autocomplete="name" maxlength="120" required></label>
    <label>{{ __('Email address') }}<input name="email" type="email" dir="ltr" value="{{ $isActive ? old('email') : '' }}" autocomplete="email" maxlength="255" required></label>
    <label>{{ $inquiry === 'contact' ? __('Phone number (optional)') : __('Mobile number') }}
        <input name="phone" type="tel" dir="ltr" value="{{ $isActive ? old('phone') : '' }}" autocomplete="tel" maxlength="40" @required($inquiry !== 'contact')>
    </label>
    @if($inquiry === 'demo')
        <label>{{ __('Business type') }}<input name="business_type" value="{{ $isActive ? old('business_type') : '' }}" maxlength="120" required></label>
        <label>{{ __('Number of employees (optional)') }}<input name="employees" type="number" value="{{ $isActive ? old('employees') : '' }}" min="1" max="10000000"></label>
    @endif
    <label class="full">{{ $inquiry === 'supplier' ? __('Product categories and company details') : __('Message or requirements') }}
        <textarea name="message" rows="4" maxlength="4000" required>{{ $isActive ? old('message', $packageMessage ?? '') : '' }}</textarea>
    </label>
    <button class="mawrid-button" type="submit">{{ __(match ($inquiry) { 'quote' => 'Send quote request', 'supplier' => 'Send supplier inquiry', default => 'Send inquiry' }) }}</button>
</form>
