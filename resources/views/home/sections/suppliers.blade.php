<section class="mawrid-supplier-band" aria-labelledby="supplier-heading">
    <div class="mawrid-shell mawrid-supplier-inner">
        <picture><img src="{{ asset('images/mawrid-procurement.jpg') }}" alt="" width="1440" height="1080" loading="lazy"></picture>
        <div class="mawrid-supplier-copy">
            <h2 id="supplier-heading">{{ __('site.supply_businesses_through_mawrid') }}</h2>
            <p>{{ __('site.if_you_manufacture_or_distribute_business_supplies_in_saudi_arabia_tell_us_about_your_company_and_product_categories_to_start_a_supplier_inquiry') }}</p>
            <a class="mawrid-button" href="{{ route('register-as-supplier') }}">{{ __('site.register_as_supplier') }}</a>
        </div>
    </div>
</section>
