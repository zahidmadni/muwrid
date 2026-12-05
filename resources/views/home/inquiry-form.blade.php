@if($isActive && ! ($supplierApplication ?? false))<x-flash/>@endif
@if($inquiry === 'supplier' && ! ($supplierApplication ?? false))<p>{{ __('site.share_your_company_details_and_product_categories_to_begin_your_supplier_application') }}</p>@endif
<form class="mawrid-inquiry-form" @if($inquiry === 'quote') id="quote-request-form" @endif method="POST" action="{{ route('home.inquiries', $inquiry) }}">
    @csrf
    @if(($supplierApplication ?? false) && $errors->any())
        <div class="full alert alert-error" role="alert">
            <strong>{{ __('Please check your details.') }}</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul>
        </div>
    @endif
    @if($inquiry === 'quote')
        <div class="full mawrid-quote-summary">
            <strong>{{ __('site.selected_categories') }}</strong>
            @if($quoteCategories)
                <ul>
                    @foreach($quoteCategories as $key => $category)
                        <li>{{ $category['title_'.app()->getLocale()] }}<input type="hidden" name="categories[]" value="{{ $key }}"></li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('categories', ['categories' => array_keys($quoteCategories)]) }}">{{ $quoteCategories ? __('site.edit_category_selection') : __('site.select_categories') }}</a>
        </div>
    @endif
    @if($inquiry !== 'contact')
        <label>{{ __('site.company_name') }}<input name="company" value="{{ $isActive ? old('company') : '' }}" autocomplete="organization" maxlength="160" required></label>
    @endif
    <label>{{ __('site.contact_person') }}<input name="name" value="{{ $isActive ? old('name') : '' }}" autocomplete="name" maxlength="120" required></label>
    <label>{{ __('site.email_address') }}<input name="email" type="email" dir="ltr" value="{{ $isActive ? old('email') : '' }}" autocomplete="email" maxlength="255" required></label>
    <label>{{ $inquiry === 'contact' ? __('site.phone_number_optional') : __('site.mobile_number') }}
        <input name="phone" type="tel" dir="ltr" value="{{ $isActive ? old('phone') : '' }}" autocomplete="tel" maxlength="40" @required($inquiry !== 'contact')>
    </label>
    @if($inquiry === 'demo')
        <label>{{ __('site.business_type') }}<input name="business_type" value="{{ $isActive ? old('business_type') : '' }}" maxlength="120" required></label>
        <label>{{ __('site.number_of_employees_optional') }}<input name="employees" type="number" value="{{ $isActive ? old('employees') : '' }}" min="1" max="10000000"></label>
    @endif
    <label class="full">{{ ($supplierApplication ?? false) ? __('supplier-requests.product_details') : ($inquiry === 'supplier' ? __('site.product_categories_and_company_details') : __('site.message_or_requirements')) }}
        <textarea name="message" rows="4" maxlength="4000" @if($supplierApplication ?? false) placeholder="{{ __('supplier-requests.product_hint') }}" @endif required>{{ $isActive ? old('message', $packageMessage ?? '') : '' }}</textarea>
    </label>
    <button class="mawrid-button" type="submit">{{ __(match ($inquiry) { 'quote' => 'Send quote request', 'supplier' => 'Send supplier inquiry', default => 'Send inquiry' }) }}</button>
</form>
