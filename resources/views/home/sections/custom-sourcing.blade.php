<section class="mawrid-custom-sourcing" aria-labelledby="custom-sourcing-heading">
    <div class="mawrid-shell">
        <header class="mawrid-custom-header">
            <h2 id="custom-sourcing-heading">{{ __('Custom sourcing & setup') }}</h2>
            <p>{{ __('Planning a new site or need something made to specification? Explore what Mawrid can source for your business.') }}</p>
        </header>

        <div class="mawrid-custom-grid">
            <article class="mawrid-custom-warehouse">
                <img src="{{ asset('images/mawrid-warehouse.jpg') }}" alt="" width="1440" height="960" loading="lazy" decoding="async">
                <div>
                    <h3>{{ __('Warehouse racking & shelving') }}</h3>
                    <p>{{ __('Share your floor plan, storage dimensions, and load requirements for a racking or shelving inquiry.') }}</p>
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
            <p>{{ __('Have drawings, dimensions, or a scope of work? Tell us what you need and where.') }}</p>
            <a class="mawrid-button" href="{{ route('contact') }}">{{ __('Discuss a custom requirement') }} <x-icon name="arrow" size="18"/></a>
        </div>
    </div>
</section>
