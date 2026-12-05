@extends('layouts.public')
@section('title', $guide[app()->getLocale()]['label'].' '.__('site.mawrid'))

@section('content')
<main id="main" class="mawrid-hospitality">
    <section class="mawrid-shell mawrid-hospitality-intro" aria-labelledby="industries-heading">
        <div class="mawrid-hospitality-copy">
            <h1 id="industries-heading">{{ $guide[app()->getLocale()]['label'] }}</h1>
            <p>{{ __('site.source_everyday_supplies_for_hotels_airport_lounges_and_airline_operations') }}</p>
            <x-industry-contact-link :industry="$industry"/>
        </div>
        <img src="{{ asset('images/mawrid-hospitality-lounge.webp') }}" alt="" width="1500" height="844" fetchpriority="high">
    </section>

    <section class="mawrid-shell mawrid-section mawrid-hospitality-operations" aria-labelledby="hospitality-operations-heading">
        <h2 id="hospitality-operations-heading">{{ __('site.supplies_for_daily_operations') }}</h2>
        <p>{{ __('site.bring_routine_purchasing_across_properties_lounges_and_airline_offices_into_one_workflow_with_your_team_s_approvals_in_place') }}</p>
        <div class="mawrid-hospitality-use-cases" data-buying-guides @if($selectedOperation) data-initial-guide="hospitality-operation-{{ $selectedOperation }}" @endif>
            <div class="mawrid-hospitality-tabs" data-guide-tabs aria-label="{{ __('site.hospitality_operations') }}" hidden>
                @foreach($operations as $key => $operation)
                    <button type="button" id="hospitality-tab-{{ $key }}" data-guide-tab aria-controls="hospitality-operation-{{ $key }}">
                        <x-icon :name="$operation['icon']" size="20"/> {{ __($operation['label']) }}
                    </button>
                @endforeach
            </div>
            @foreach($operations as $key => $operation)
                <article class="mawrid-hospitality-use-case" id="hospitality-operation-{{ $key }}" data-guide-panel>
                    <img src="{{ asset($operation['image']) }}" alt="" width="635" height="611" loading="lazy" decoding="async">
                    <div class="mawrid-hospitality-use-case-copy">
                        <h3>{{ __($operation['title']) }}</h3>
                        <h4 class="mawrid-hospitality-supplies-label">{{ __('site.typical_supplies') }}</h4>
                        <ul class="mawrid-hospitality-supplies">
                            @foreach($operation['supplies'] as $item)
                                <li>{{ __($item) }}</li>
                            @endforeach
                        </ul>
                        <div class="mawrid-hospitality-use-case-details">
                            <h4>{{ __('site.what_to_prepare') }}</h4>
                            <p>{{ __($operation['prepare']) }}</p>
                            <x-industry-contact-link :industry="$industry" :operation="$key" :operation-label="$operation['label']"/>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @include('home.sections.purchase-workflow', [
        'workflowHeading' => 'Follow a lounge restock from request to approval',
        'workflowTitle' => 'Lounge restock',
        'workflowOperation' => 'lounge',
        'workflowItems' => ['Coffee and tea supplies' => 12, 'Paper napkins' => 48, 'Disposable cups' => 24],
    ])

    <x-sector-inquiry :industry="$industry" :industry-label="$industryLabel"
        :operations="$operations" :selected-operation="$selectedOperation"/>
</main>
@endsection
