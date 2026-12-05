<section class="mawrid-custom-sourcing" aria-labelledby="custom-sourcing-heading">
    <div class="mawrid-shell">
        <header class="mawrid-custom-header">
            <h2 id="custom-sourcing-heading">{{ __('site.custom_sourcing_setup') }}</h2>
            <p>{{ __('site.planning_a_new_site_or_need_something_made_to_specification_explore_what_mawrid_can_source_for_your_business') }}</p>
        </header>

        <div class="mawrid-custom-grid">
            <article class="mawrid-custom-warehouse">
                <img src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" width="1440" height="960" loading="lazy" decoding="async">
                <div>
                    <h3>{{ __('site.warehouse_racking_shelving') }}</h3>
                    <p>{{ __('site.share_your_floor_plan_storage_dimensions_and_load_requirements_for_a_racking_or_shelving_inquiry') }}</p>
                </div>
            </article>

            @foreach([
                ['box', 'Custom packaging', 'Specify the dimensions, materials, and quantities for packaging made to fit your products.'],
                ['building', 'Office furniture & setup', 'Furnish a new office or reconfigure an existing workspace. Tell us which rooms and workstations need equipping.'],
                ['settings', 'Custom tables & trolleys', 'Source worktables, quality-control tables, and trolleys made to your dimensions and operating needs.'],
                ['users', 'Manpower supply', 'Tell us the roles, worksite, and headcount you need for your operation.'],
            ] as [$icon, $title, $description])
                <article class="mawrid-custom-service">
                    <span class="mawrid-custom-icon"><x-icon :name="$icon" size="22"/></span>
                    <h3>{{ __($title) }}</h3>
                    <p>{{ __($description) }}</p>
                </article>
            @endforeach
        </div>

        <div class="mawrid-custom-contact">
            <p>{{ __('site.have_drawings_dimensions_or_a_scope_of_work_tell_us_what_you_need_and_where') }}</p>
            <a class="mawrid-button" href="{{ route('contact') }}">{{ __('site.discuss_a_custom_requirement') }} <x-icon name="arrow" size="18"/></a>
        </div>
    </div>
</section>
